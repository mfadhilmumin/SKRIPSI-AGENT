"""Conversational & Grounded Agentic API for the Word Skripsi Agent."""

from collections.abc import Callable
import json
import os
import queue
import re
import threading
import time
import unicodedata
import io
from pathlib import Path
from pypdf import PdfReader
from typing import Any, Literal

from dotenv import load_dotenv
from fastapi import FastAPI, HTTPException, UploadFile, File
from fastapi.middleware.cors import CORSMiddleware
from fastapi.responses import HTMLResponse, StreamingResponse
from google import genai
from google.genai import errors as genai_errors
from google.genai import types
from openai import OpenAI, OpenAIError
from pydantic import BaseModel, Field, model_validator
import requests

from academic_search import search_academic
from grounding_loader import exact_evidence, guideline_quotes, load_grounding


load_dotenv()
app = FastAPI(title="Word AI Agent Skripsi", version="2.0.0")
app.add_middleware(
    CORSMiddleware,
    allow_origins=["https://localhost:5173", "https://127.0.0.1:5173"],
    allow_methods=["GET", "POST"],
    allow_headers=["*"],
)

DEFAULT_MODEL = "gemini-2.5-flash"
LEGACY_MODEL = "gemini-3.5-flash-lite"
GEMINI_MAX_OUTPUT_TOKENS = 32_768
DEFAULT_ROUTER_BASE_URL = "http://127.0.0.1:20128/v1"
DEFAULT_ROUTER_API_KEY = "sk-9router"
DEFAULT_ROUTER_MODEL = "auto"
ROUTER_FAILURE_TTL_SECONDS = 60.0

RouteId = Literal["9router", "gemini"]

# Shared state consumed by the PT Dillunk AI 3D office view.
_office_activity_lock = threading.Lock()
_office_activity: dict[str, Any] = {"status": "idle", "updated_at": time.time(), "detail": "Standby"}
_OFFICE_TEMPLATE = Path(__file__).resolve().parent.parent / "PT Dillunk AI" / "office-3d.blade.php"


def _set_office_activity(status: str, detail: str = "") -> None:
    with _office_activity_lock:
        _office_activity.update({"status": status, "detail": detail, "updated_at": time.time()})


def _office_status_payload() -> dict[str, Any]:
    with _office_activity_lock:
        activity = dict(_office_activity)
    return {"activity": activity, "status": activity["status"], "detail": activity["detail"], "updated_at": activity["updated_at"]}

BlockType = Literal[
    "gambar",
    "sampul_judul",
    "sampul_teks",
    "pengesahan_teks",
    "judul_bab",
    "sub_bab",
    "sub_sub_bab",
    "paragraf",
    "poin_bernomor",
    "daftar_pustaka",
    "tabel",
]
ActionMode = Literal["insert", "replace_selection", "format_document", "none"]

DOI_PATTERN = re.compile(
    r"(?:https?://(?:dx\.)?doi\.org/)?(10\.\d{4,9}/[^\s,;<>\"'\]\)]+)",
    flags=re.IGNORECASE,
)
PAREN_GROUP_PATTERN = re.compile(r"\(([^()\n]{2,200})\)")
CITATION_SEGMENT_PATTERN = re.compile(
    r"^\s*([A-Za-zÀ-ÖØ-öø-ÿ][A-Za-zÀ-ÖØ-öø-ÿ\s.,&'\-]+?)\s*,\s*((?:19|20)\d{2}[a-z]?)\s*$"
)
_NON_AUTHOR_CITATION_PREFIXES = {
    "bab",
    "subbab",
    "tabel",
    "gambar",
    "bagan",
    "lampiran",
    "pasal",
    "ayat",
}


class ChatMessage(BaseModel):
    role: Literal["user", "assistant"]
    content: str = Field(min_length=1, max_length=6_000)


class DocumentBlock(BaseModel):
    tipe: BlockType
    teks: str = Field(default="", max_length=12_000)
    lampiran_id: str = Field(default="", max_length=100)
    judul_tabel: str = Field(default="", max_length=300)
    header: list[str] = Field(default_factory=list, max_length=15)
    baris: list[list[str]] = Field(default_factory=list, max_length=100)
    base64_gambar: str = Field(default="", max_length=8_000_000)
    nomor_gambar: str = Field(default="", max_length=50)
    keterangan_gambar: str = Field(default="", max_length=500)
    lebar_pt: float = Field(default=400, ge=1, le=400)

    @model_validator(mode="after")
    def validate_content(self) -> "DocumentBlock":
        if self.tipe == "gambar":
            if not self.base64_gambar or not self.keterangan_gambar:
                raise ValueError("Blok gambar harus memiliki Base64 dan keterangan.")
        elif self.tipe == "tabel":
            if not self.judul_tabel.strip() or not self.header:
                raise ValueError("Blok tabel harus memiliki judul dan header.")
            if any(len(row) != len(self.header) for row in self.baris):
                raise ValueError(
                    "Setiap baris tabel harus memiliki jumlah kolom yang sama."
                )
        elif not self.teks.strip():
            raise ValueError("Blok non-tabel harus memiliki teks.")
        if self.tipe == "poin_bernomor":
            self.teks = _normalize_numbered_point(self.teks)
        return self


class VerifiedSource(BaseModel):
    jenis: Literal["artikel", "pedoman", "fakta_proyek"]
    judul: str
    doi: str | None = None
    authors: list[str] = Field(default_factory=list)
    year: int | None = None
    journal: str | None = None
    sitasi_apa: str | None = None
    kutipan_pedoman: str | None = None
    kutipan_fakta: str | None = None
    url: str | None = None


class ChatRequest(BaseModel):
    pesan: str = Field(min_length=1, max_length=8_000)
    konteks_upload: str | None = Field(default=None, max_length=80_000)
    lampiran_ids: list[str] = Field(default_factory=list, max_length=20)
    konteks_bab: str | None = Field(default=None, max_length=100)
    konteks_dokumen: str | None = Field(default=None, max_length=8_000)
    selected_text: str | None = Field(default=None, max_length=16_000)
    messages: list[ChatMessage] = Field(default_factory=list, max_length=20)


class ChatResponse(BaseModel):
    penjelasan_chat: str
    daftar_sumber_terverifikasi: list[VerifiedSource]
    blok_dokumen_word: list[DocumentBlock]
    peringatan: list[str] = Field(default_factory=list)
    mode_aksi: ActionMode = "none"
    jalur_ai: RouteId | None = None
    label_jalur_ai: str | None = None
    model_aktif: str | None = None


class AuditFinding(BaseModel):
    aspek: str
    temuan: str
    saran: str


class ParaphraseSuggestion(BaseModel):
    teks_asli: str
    saran_parafrase: str
    catatan_atribusi: str


class DocumentAuditRequest(BaseModel):
    teks_dokumen: str = Field(min_length=1, max_length=60_000)


class DocumentAuditResponse(BaseModel):
    ringkasan: str
    koherensi: list[AuditFinding]
    temuan_sitasi: list[AuditFinding]
    doi_terdeteksi: list[str]
    saran_parafrase_berintegritas: list[ParaphraseSuggestion]
    peringatan: list[str] = Field(default_factory=list)
    jalur_ai: RouteId | None = None
    label_jalur_ai: str | None = None
    model_aktif: str | None = None


class SearchRequest(BaseModel):
    query: str = Field(min_length=2, max_length=500)
    limit: int = Field(default=5, ge=1, le=10)


class ClaimRequest(BaseModel):
    klaim: list[str] = Field(min_length=1, max_length=30)


class ClaimResult(BaseModel):
    klaim: str
    status: Literal["didukung_teks_sumber", "tidak_ditemukan"]
    bukti: str | None = None


DRAFT_RESPONSE_SCHEMA = {
    "type": "object",
    "properties": {
        "analisis_internal_agen": {"type": "string"},
        "mode_aksi": {
            "type": "string",
            "enum": ["none", "insert", "replace_selection", "format_document"],
        },
        "penjelasan_chat": {"type": "string"},
        "blok_dokumen_word": {
            "type": "array",
            "items": {
                "type": "object",
                "properties": {
                    "tipe": {
                        "type": "string",
                        "enum": [
                            "gambar",
                            "sampul_judul",
                            "sampul_teks",
                            "pengesahan_teks",
                            "judul_bab",
                            "sub_bab",
                            "sub_sub_bab",
                            "paragraf",
                            "poin_bernomor",
                            "daftar_pustaka",
                            "tabel",
                        ],
                    },
                    "teks": {"type": "string"},
                    "lampiran_id": {"type": "string"},
                    "keterangan_gambar": {"type": "string"},
                    "judul_tabel": {"type": "string"},
                    "header": {"type": "array", "items": {"type": "string"}},
                    "baris": {
                        "type": "array",
                        "items": {
                            "type": "array",
                            "items": {"type": "string"},
                        },
                    },
                },
                "required": ["tipe", "teks", "judul_tabel", "header", "baris"],
            },
        },
    },
    "required": ["analisis_internal_agen", "mode_aksi", "penjelasan_chat", "blok_dokumen_word"],
}

AUDIT_RESPONSE_SCHEMA = {
    "type": "object",
    "properties": {
        "ringkasan": {"type": "string"},
        "koherensi": {
            "type": "array",
            "items": {
                "type": "object",
                "properties": {
                    "aspek": {"type": "string"},
                    "temuan": {"type": "string"},
                    "saran": {"type": "string"},
                },
                "required": ["aspek", "temuan", "saran"],
            },
        },
        "temuan_sitasi": {
            "type": "array",
            "items": {
                "type": "object",
                "properties": {
                    "aspek": {"type": "string"},
                    "temuan": {"type": "string"},
                    "saran": {"type": "string"},
                },
                "required": ["aspek", "temuan", "saran"],
            },
        },
        "saran_parafrase_berintegritas": {
            "type": "array",
            "items": {
                "type": "object",
                "properties": {
                    "teks_asli": {"type": "string"},
                    "saran_parafrase": {"type": "string"},
                    "catatan_atribusi": {"type": "string"},
                },
                "required": ["teks_asli", "saran_parafrase", "catatan_atribusi"],
            },
        },
    },
    "required": [
        "ringkasan",
        "koherensi",
        "temuan_sitasi",
        "saran_parafrase_berintegritas",
    ],
}

ACADEMIC_SEARCH_TOOL = types.Tool(
    function_declarations=[
        types.FunctionDeclaration(
            name="search_academic_journals",
            description=(
                "Cari artikel jurnal ilmiah asli ber-DOI dari OpenAlex dan Crossref. "
                "Panggil HANYA ketika permintaan membutuhkan teori ilmiah, kajian pustaka, "
                "tinjauan literatur, penelitian terdahulu, sitasi jurnal, atau pencarian artikel. "
                "Jangan dipanggil untuk membuat Sampul, Halaman Pengesahan, Rumusan Masalah, "
                "Tujuan/Manfaat, Jadwal Penelitian, diskusi format UNM, atau revisi bahasa biasa."
            ),
            parameters=types.Schema(
                type="OBJECT",
                properties={
                    "query": types.Schema(
                        type="STRING",
                        description=(
                            "Kata kunci pencarian akademik ringkas (2-7 kata) sesuai topik penelitian."
                        ),
                    ),
                    "limit": types.Schema(
                        type="INTEGER",
                        description="Jumlah artikel maksimal yang dicari (1 sampai 10).",
                    ),
                },
                required=["query"],
            ),
        )
    ]
)

OPENAI_ACADEMIC_SEARCH_TOOL: dict[str, Any] = {
    "type": "function",
    "function": {
        "name": "search_academic_journals",
        "description": (
            "Cari artikel jurnal ilmiah asli ber-DOI dari OpenAlex dan Crossref. "
            "Panggil HANYA ketika permintaan membutuhkan teori ilmiah, kajian pustaka, "
            "tinjauan literatur, penelitian terdahulu, sitasi jurnal, atau pencarian artikel. "
            "Jangan dipanggil untuk membuat Sampul, Halaman Pengesahan, Rumusan Masalah, "
            "Tujuan/Manfaat, Jadwal Penelitian, diskusi format UNM, atau revisi bahasa biasa."
        ),
        "parameters": {
            "type": "object",
            "properties": {
                "query": {
                    "type": "string",
                    "description": "Kata kunci pencarian akademik ringkas (2-7 kata) sesuai topik penelitian.",
                },
                "limit": {
                    "type": "integer",
                    "description": "Jumlah artikel maksimal yang dicari (1 sampai 10).",
                },
            },
            "required": ["query"],
        },
    },
}

_router_state_lock = threading.Lock()
_last_9router_failure: tuple[str, str, str, float, str] | None = None
_last_audit_route = threading.local()
_attachment_lock = threading.Lock()
_attachment_store: dict[str, str] = {}
_attachment_counter = 0


def _is_explicit_format_command(text: str) -> bool:
    stripped = text.strip()
    if not stripped or "?" in stripped:
        return False
    if re.search(
        r"\b(jangan|tidak|bukan|bagaimana|apa|apakah|jelaskan|cek|aturan)\b",
        stripped,
        flags=re.IGNORECASE,
    ):
        return False
    return bool(
        re.match(
            r"^(?:tolong\s+)?(?:rapikan|format(?:kan)?)\s+(?:seluruh\s+)?(?:format\s+)?(?:dokumen\s+)?(?:skripsi\s+)?(?:unm)?\.?$",
            stripped,
            flags=re.IGNORECASE,
        )
        or re.search(
            r"\b(?:rapikan|format(?:kan)?)\s+seluruh\s+dokumen\b",
            stripped,
            flags=re.IGNORECASE,
        )
    )


def _is_explicit_selection_delete(text: str, selected_text: str) -> bool:
    if not selected_text:
        return False
    stripped = text.strip()
    if re.search(
        r"\b(ganti|revisi|perbaiki|ubah|parafrase|tulis|tambahkan|lanjut)\b",
        stripped,
        flags=re.IGNORECASE,
    ):
        return False
    return bool(
        re.search(
            r"\b(hapus|hilangkan|buang)\b.*\b(bagian|teks|seleksi|terpilih|pilihan|diblok|ini|tersebut)\b",
            stripped,
            flags=re.IGNORECASE,
        )
        or re.match(r"^(?:tolong\s+)?(?:hapus|hilangkan)\.?\s*$", stripped, flags=re.IGNORECASE)
    )


def _normalise_doi(value: str) -> str:
    cleaned = re.sub(
        r"^https?://(?:dx\.)?doi\.org/",
        "",
        value.strip(),
        flags=re.IGNORECASE,
    )
    return cleaned.rstrip(".,;:)]}>'\"").casefold()


def _extract_dois(text: str) -> list[str]:
    found: list[str] = []
    seen: set[str] = set()
    for match in DOI_PATTERN.findall(text):
        normalized = _normalise_doi(match)
        if normalized and normalized not in seen:
            seen.add(normalized)
            found.append(match.rstrip(".,;:)]}>'\""))
    return found


def _configured_model() -> str:
    configured = os.getenv("GEMINI_MODEL", "").strip()
    if not configured or configured == LEGACY_MODEL:
        return DEFAULT_MODEL
    return configured


def _use_9router() -> bool:
    return os.getenv("USE_9ROUTER", "false").strip().casefold() in {
        "1",
        "true",
        "yes",
        "on",
    }


def _router_base_url() -> str:
    return os.getenv("ROUTER_BASE_URL", DEFAULT_ROUTER_BASE_URL).strip().rstrip("/")


def _router_api_key() -> str:
    return os.getenv("ROUTER_API_KEY", DEFAULT_ROUTER_API_KEY).strip() or DEFAULT_ROUTER_API_KEY


_router_model_cache: tuple[str, float] | None = None
_router_failed_models: dict[str, float] = {}
_router_selection_lock = threading.Lock()
_ROUTER_PROBE_TTL_SECONDS = 600.0

def _is_model_blacklisted(model_id: str, now: float) -> bool:
    failed_at = _router_failed_models.get(model_id)
    if failed_at is None:
        return False
    if now - failed_at < _ROUTER_PROBE_TTL_SECONDS:
        return True
    _router_failed_models.pop(model_id, None)
    return False

def _mark_router_model_failed(model_id: str) -> None:
    global _router_model_cache
    _router_failed_models[model_id] = time.monotonic()
    if _router_model_cache and _router_model_cache[0] == model_id:
        _router_model_cache = None

def _router_model_candidates() -> list[str]:
    configured = os.getenv("ROUTER_MODEL", DEFAULT_ROUTER_MODEL).strip() or DEFAULT_ROUTER_MODEL
    if configured.casefold() != "auto":
        return [configured]
    now = time.monotonic()
    try:
        response = requests.get(
            f"{_router_base_url()}/models",
            headers={"Authorization": f"Bearer {_router_api_key()}"},
            timeout=3,
        )
        response.raise_for_status()
        models = response.json().get("data", [])
        names = [str(item.get("id", "")) for item in models if isinstance(item, dict) and item.get("id")]
        priorities = (
            "claude-3-7-sonnet",
            "claude-sonnet",
            "gemini-2.5-pro",
            "gpt-4o",
            "o3-mini",
            "skripsi-combo",
            "reasoning",
            "combo",
        )
        eligible = [
            name
            for name in names
            if not any(token in name.casefold() for token in ("lite", "mini"))
            and not _is_model_blacklisted(name, now)
        ]
        ordered: list[str] = []
        seen_provider_priority: set[tuple[str, str]] = set()
        for priority in priorities:
            for name in eligible:
                if priority not in name.casefold():
                    continue
                provider = name.split("/", 1)[0] if "/" in name else name
                key = (provider, priority)
                if key in seen_provider_priority:
                    continue
                seen_provider_priority.add(key)
                if name not in ordered:
                    ordered.append(name)
        for name in eligible:
            if name not in ordered:
                ordered.append(name)
                if len(ordered) >= 8:
                    break
        return ordered or [DEFAULT_ROUTER_MODEL]
    except (requests.RequestException, ValueError, TypeError, KeyError):
        return [DEFAULT_ROUTER_MODEL]

def _probe_candidate_model(client: OpenAI, model_id: str) -> bool:
    try:
        completion = client.chat.completions.create(
            model=model_id,
            messages=[{"role": "user", "content": 'Balas JSON: {"ok": true}'}],
            max_tokens=16,
            temperature=0,
        )
        choices = getattr(completion, "choices", None) or []
        return bool(choices and getattr(choices[0], "message", None))
    except (OpenAIError, requests.RequestException, OSError, ValueError, TypeError):
        return False

def _router_model() -> str:
    configured = os.getenv("ROUTER_MODEL", DEFAULT_ROUTER_MODEL).strip() or DEFAULT_ROUTER_MODEL
    if configured.casefold() != "auto":
        return configured
    global _router_model_cache
    with _router_selection_lock:
        now = time.monotonic()
        if (
            _router_model_cache
            and now - _router_model_cache[1] < _ROUTER_PROBE_TTL_SECONDS
            and not _is_model_blacklisted(_router_model_cache[0], now)
        ):
            return _router_model_cache[0]
        candidates = _router_model_candidates()
        base_url = _router_base_url()
        selected = candidates[0]
        if base_url:
            probe_client = OpenAI(
                base_url=base_url,
                api_key=_router_api_key(),
                timeout=6.0,
                max_retries=0,
            )
            for candidate in candidates[:5]:
                if _probe_candidate_model(probe_client, candidate):
                    selected = candidate
                    break
                _router_failed_models[candidate] = time.monotonic()
        _router_model_cache = (selected, time.monotonic())
        return selected

def _ordered_router_models() -> list[str]:
    primary = _router_model()
    candidates = [primary]
    for candidate in _router_model_candidates():
        if candidate not in candidates:
            candidates.append(candidate)
    return candidates

def _router_timeout() -> float:
    try:
        return max(5.0, float(os.getenv("ROUTER_TIMEOUT", "110") or "110"))
    except ValueError:
        return 110.0

def _has_gemini_key() -> bool:
    return bool(os.getenv("GEMINI_API_KEY", "").strip())


def _route_label(route: RouteId) -> str:
    return "9Router Proxy" if route == "9router" else "Direct Gemini"


def _record_9router_success() -> None:
    global _last_9router_failure
    with _router_state_lock:
        _last_9router_failure = None


def _record_9router_failure(reason: str) -> None:
    global _last_9router_failure
    with _router_state_lock:
        _last_9router_failure = (
            _router_base_url(),
            _router_api_key(),
            _router_model(),
            time.monotonic(),
            reason,
        )


def _recent_9router_failure() -> str | None:
    with _router_state_lock:
        if _last_9router_failure is None:
            return None
        base_url, api_key, model, ts, reason = _last_9router_failure
        if (
            base_url != _router_base_url()
            or api_key != _router_api_key()
            or model != _router_model()
        ):
            return None
        if time.monotonic() - ts > ROUTER_FAILURE_TTL_SECONDS:
            return None
        return reason


def _probe_9router_models(timeout: float = 3.0) -> tuple[bool, str | None]:
    base_url = _router_base_url()
    if not base_url:
        return False, "ROUTER_BASE_URL kosong"
    try:
        response = requests.get(
            f"{base_url}/models",
            headers={"Authorization": f"Bearer {_router_api_key()}"},
            timeout=timeout,
        )
        if response.status_code == 200:
            return True, None
        return False, f"HTTP {response.status_code}"
    except requests.RequestException as exc:
        return False, str(exc)


def _resolve_health_route() -> dict[str, Any]:
    gemini_model = _configured_model()
    has_gemini = _has_gemini_key()
    use_router = _use_9router()
    if use_router and _router_base_url():
        router_model = _router_model()
        reachable, probe_error = _probe_9router_models()
        recent_failure = _recent_9router_failure()
        if reachable and not recent_failure:
            return {
                "status": "ok",
                "provider": "9Router Proxy",
                "model": router_model,
                "active_route": "9router",
                "route_label": "9Router Proxy",
                "label_jalur_ai": "9Router Proxy",
                "use_9router": True,
                "router_base_url": _router_base_url(),
                "router_reachable": True,
                "fallback_available": has_gemini,
                "fallback_reason": None,
                "gemini_model": gemini_model,
            }
        router_reason = recent_failure or probe_error or "9Router tidak merespons"
        if has_gemini:
            return {
                "status": "ok",
                "provider": "Google Gemini",
                "model": gemini_model,
                "active_route": "gemini",
                "route_label": "Direct Gemini",
                "label_jalur_ai": "Direct Gemini",
                "use_9router": True,
                "router_base_url": _router_base_url(),
                "router_reachable": reachable,
                "router_error": router_reason,
                "fallback_reason": router_reason,
                "fallback_available": True,
                "gemini_model": gemini_model,
            }
        return {
            "status": "degraded",
            "provider": "9Router Proxy",
            "model": router_model,
            "active_route": "9router",
            "route_label": "9Router Proxy",
            "label_jalur_ai": "9Router Proxy",
            "use_9router": True,
            "router_base_url": _router_base_url(),
            "router_reachable": False,
            "router_error": router_reason,
            "fallback_reason": router_reason,
            "fallback_available": False,
            "gemini_model": gemini_model,
        }
    return {
        "status": "ok",
        "provider": "Google Gemini",
        "model": gemini_model,
        "active_route": "gemini",
        "route_label": "Direct Gemini",
        "label_jalur_ai": "Direct Gemini",
        "use_9router": False,
        "router_reachable": False,
        "fallback_available": False,
        "fallback_reason": None,
        "gemini_model": gemini_model,
    }


def _parse_json_object(raw_text: str) -> dict[str, Any]:
    cleaned = raw_text.strip()
    if cleaned.startswith("```"):
        cleaned = re.sub(r"^```(?:json)?\s*", "", cleaned, flags=re.IGNORECASE)
        cleaned = re.sub(r"\s*```$", "", cleaned)
        cleaned = cleaned.strip()
    try:
        parsed = json.loads(cleaned)
    except json.JSONDecodeError:
        start = cleaned.find("{")
        end = cleaned.rfind("}")
        if start == -1 or end <= start:
            raise
        parsed = json.loads(cleaned[start : end + 1])
    if not isinstance(parsed, dict):
        raise ValueError("Respons terstruktur harus berupa objek JSON.")
    return parsed


def _schema_json_instruction(kind: Literal["draft", "audit"]) -> str:
    if kind == "draft":
        return (
            "FORMAT OUTPUT WAJIB: Kembalikan HANYA satu objek JSON valid (tanpa teks atau markdown di luar JSON) "
            "dengan struktur persis berikut:\n"
            "{\n"
            '  "analisis_internal_agen": "string (WAJIB DIISI PERTAMA SEBELUM MENULIS BLOK: petakan (a) kerangka logika per paragraf, (b) hubungan sebab-akibat antar fenomena, (c) posisi setiap jurnal DOI terverifikasi sebagai penguat argumen, dan (d) pengecekan kepatuhan Pedoman UNM 2025 serta fakta asli sistem SIGPT)",\n'
            '  "mode_aksi": "none" | "insert" | "replace_selection" | "format_document",\n'
            '  "penjelasan_chat": "string",\n'
            '  "blok_dokumen_word": [\n'
            "    {\n"
            '      "tipe": "gambar" | "sampul_judul" | "sampul_teks" | "pengesahan_teks" | "judul_bab" | "sub_bab" | "sub_sub_bab" | "paragraf" | "poin_bernomor" | "daftar_pustaka" | "tabel",\n'
            '      "teks": "string (kosongkan jika tipe tabel/gambar)",\n'
            '      "lampiran_id": "string (wajib jika tipe gambar, kosongkan jika bukan gambar)",\n'
            '      "keterangan_gambar": "string (wajib jika tipe gambar, kosongkan jika bukan gambar)",\n'
            '      "judul_tabel": "string (wajib jika tipe tabel, kosongkan jika bukan tabel)",\n'
            '      "header": ["string"] (kosongkan [] jika bukan tabel),\n'
            '      "baris": [["string"]] (kosongkan [] jika bukan tabel)\n'
            "    }\n"
            "  ]\n"
            "}"
        )
    return (
        "FORMAT OUTPUT WAJIB: Kembalikan HANYA satu objek JSON valid (tanpa teks atau markdown di luar JSON) "
        "dengan struktur persis berikut:\n"
        "{\n"
        '  "ringkasan": "string",\n'
        '  "koherensi": [{"aspek": "string", "temuan": "string", "saran": "string"}],\n'
        '  "temuan_sitasi": [{"aspek": "string", "temuan": "string", "saran": "string"}],\n'
        '  "saran_parafrase_berintegritas": [{"teks_asli": "string", "saran_parafrase": "string", "catatan_atribusi": "string"}]\n'
        "}"
    )


def _openai_create_completion(
    client: OpenAI,
    *,
    use_json_object: bool,
    **kwargs: Any,
) -> Any:
    request_kwargs = dict(kwargs)
    if use_json_object:
        request_kwargs["response_format"] = {"type": "json_object"}
    try:
        return client.chat.completions.create(**request_kwargs)
    except OpenAIError as exc:
        if use_json_object and "response_format" in str(exc).lower():
            request_kwargs.pop("response_format", None)
            return client.chat.completions.create(**request_kwargs)
        raise


def _all_block_text(blocks: list[DocumentBlock]) -> str:
    return "\n".join(
        text
        for block in blocks
        for text in (
            block.teks,
            block.judul_tabel,
            *block.header,
            *(cell for row in block.baris for cell in row),
        )
    )


def _apa_author_name(name: str) -> str:
    cleaned = " ".join(name.split())
    if not cleaned or "," in cleaned:
        return cleaned
    parts = cleaned.split()
    if len(parts) == 1:
        return cleaned
    surname, given_names = parts[-1], parts[:-1]
    initials = " ".join(f"{part[0].upper()}." for part in given_names if part)
    return f"{surname}, {initials}"


def _verified_source(paper: dict[str, Any]) -> VerifiedSource:
    authors = paper.get("authors") or []
    title = paper["title"]
    year = paper.get("year")
    journal = paper.get("journal")
    doi = paper["doi"]
    publication_year = str(year) if year else "n.d."
    if authors:
        author_names = [_apa_author_name(name) for name in authors]
        if len(author_names) == 1:
            formatted_authors = author_names[0]
        elif len(author_names) == 2:
            formatted_authors = f"{author_names[0]} & {author_names[1]}"
        else:
            formatted_authors = f"{', '.join(author_names[:-1])}, & {author_names[-1]}"
        citation = f"{formatted_authors} ({publication_year}). {title}."
    else:
        citation = f"{title}. ({publication_year})."
    if journal:
        citation += f" {journal}."
    citation += f" https://doi.org/{doi}"
    return VerifiedSource(
        jenis="artikel",
        judul=title,
        doi=doi,
        authors=authors,
        year=year,
        journal=journal,
        sitasi_apa=citation,
        url=f"https://doi.org/{doi}",
    )


def _generate_content_with_fallback(
    client: genai.Client,
    model: str,
    contents: Any,
    config: types.GenerateContentConfig,
) -> tuple[Any, str | None]:
    try:
        response = client.models.generate_content(
            model=model,
            contents=contents,
            config=config,
        )
        return response, None
    except genai_errors.APIError as exc:
        if exc.code != 404 or model == LEGACY_MODEL:
            raise
        fallback_model = LEGACY_MODEL if model == DEFAULT_MODEL else DEFAULT_MODEL
        response = client.models.generate_content(
            model=fallback_model,
            contents=contents,
            config=config,
        )
        warning = (
            f"Model {model} tidak tersedia untuk API key ini; "
            f"respons dibuat dengan {fallback_model}."
        )
        return response, warning

def _generate_structured_json_with_9router(
    system_instruction: str,
    payload: dict[str, Any],
) -> tuple[dict[str, Any], str]:
    base_url = _router_base_url()
    if not base_url:
        raise ValueError("ROUTER_BASE_URL belum dikonfigurasi.")
    client = OpenAI(
        base_url=base_url,
        api_key=_router_api_key(),
        timeout=_router_timeout(),
        max_retries=0,
    )
    last_exc: Exception | None = None
    for model in _ordered_router_models():
        try:
            completion = _openai_create_completion(
                client,
                use_json_object=True,
                model=model,
                temperature=0.1,
                messages=[
                    {
                        "role": "system",
                        "content": f"{system_instruction}\n\n{_schema_json_instruction('audit')}",
                    },
                    {"role": "user", "content": json.dumps(payload, ensure_ascii=False)},
                ],
            )
            choices = getattr(completion, "choices", None) or []
            if not choices or not getattr(choices[0], "message", None):
                raise ValueError("9Router mengembalikan respons kosong.")
            content = choices[0].message.content or ""
            if not content.strip():
                raise ValueError("9Router mengembalikan konten kosong.")
            result = _parse_json_object(content)
            used_model = str(getattr(completion, "model", None) or model)
            global _router_model_cache
            _router_model_cache = (model, time.monotonic())
            return result, used_model
        except (OpenAIError, requests.RequestException, OSError, ValueError, TypeError, json.JSONDecodeError) as exc:
            last_exc = exc
            _mark_router_model_failed(model)
            continue
    if last_exc is not None:
        raise last_exc
    raise ValueError("Tidak ada model 9Router yang berhasil merespons.")


def _generate_structured_json_with_gemini(
    system_instruction: str,
    payload: dict[str, Any],
    schema: dict[str, Any],
) -> tuple[dict[str, Any], str | None, str]:
    api_key = os.getenv("GEMINI_API_KEY", "").strip()
    if not api_key:
        raise HTTPException(
            status_code=503,
            detail="Generasi AI belum aktif. Isi GEMINI_API_KEY atau aktifkan 9Router pada backend/.env.",
        )
    model = _configured_model()
    config = types.GenerateContentConfig(
        system_instruction=system_instruction,
        temperature=0.1,
        max_output_tokens=GEMINI_MAX_OUTPUT_TOKENS,
        response_mime_type="application/json",
        response_schema=schema,
    )
    try:
        with genai.Client(api_key=api_key) as client:
            response, fallback_warning = _generate_content_with_fallback(
                client,
                model,
                json.dumps(payload, ensure_ascii=False),
                config,
            )
        content = response.text
        if not content:
            raise ValueError("Gemini mengembalikan respons kosong.")
        result = _parse_json_object(content)
        return result, fallback_warning, model
    except genai_errors.APIError as exc:
        raise HTTPException(status_code=502, detail=f"Gemini API gagal: {exc}") from exc
    except (KeyError, ValueError, TypeError, json.JSONDecodeError) as exc:
        raise HTTPException(
            status_code=502, detail=f"Gemini mengembalikan JSON tidak valid: {exc}"
        ) from exc


def _generate_structured_json(
    system_instruction: str,
    payload: dict[str, Any],
    schema: dict[str, Any],
) -> tuple[dict[str, Any], str | None]:
    router_warning: str | None = None
    if _use_9router() and _router_base_url():
        try:
            result, used_model = _generate_structured_json_with_9router(
                system_instruction, payload
            )
            _record_9router_success()
            _last_audit_route.value = ("9router", used_model)
            return result, None
        except (OpenAIError, requests.RequestException, OSError, ValueError, TypeError, json.JSONDecodeError) as exc:
            reason = str(exc)
            _record_9router_failure(reason)
            if not _has_gemini_key():
                raise HTTPException(
                    status_code=502,
                    detail=f"9Router Proxy gagal ({reason}) dan GEMINI_API_KEY belum diisi.",
                ) from exc
            router_warning = (
                f"9Router Proxy tidak aktif atau menolak koneksi ({reason}); "
                "dialihkan otomatis ke Direct Gemini API."
            )

    result, gemini_warning, gemini_model = _generate_structured_json_with_gemini(
        system_instruction, payload, schema
    )
    _last_audit_route.value = ("gemini", gemini_model)
    combined_warning = " ".join(w for w in (router_warning, gemini_warning) if w) or None
    return result, combined_warning


def _normalize_numbered_point(text: str) -> str:
    lines: list[str] = []
    for raw_line in text.splitlines():
        line = raw_line.strip()
        if not line:
            continue
        line = re.sub(r"^(\d+(?:\.\d+)*)\.\s*([^\s\d])", r"\1. \2", line)
        line = re.sub(r"^(\d+(?:\.\d+)*)\)\s*(\S)", r"\1) \2", line)
        lines.append(line)
    return "\n".join(lines)


def _fold_ascii(text: str) -> str:
    decomposed = unicodedata.normalize("NFD", text)
    return "".join(ch for ch in decomposed if unicodedata.category(ch) != "Mn")


def _extract_first_author_surname(authors: list[str] | None) -> str | None:
    if not authors:
        return None
    cleaned = " ".join(str(authors[0]).split())
    if not cleaned:
        return None
    if "," in cleaned:
        surname = cleaned.split(",", 1)[0].strip()
    else:
        tokens = [
            tok
            for tok in cleaned.split()
            if not re.fullmatch(r"(?:jr|sr|ii|iii|iv)\.?", tok, flags=re.IGNORECASE)
        ]
        surname = tokens[-1].rstrip(".,") if tokens else ""
    return surname if len(surname) >= 2 else None


def _is_surname_and_year_cited_in_text(
    surname: str,
    year: str | int | None,
    text: str,
) -> bool:
    if not surname or not year or not text:
        return False
    year_str = str(year).strip()
    if not re.fullmatch(r"\d{4}", year_str):
        return False
    folded_text = _fold_ascii(text)
    folded_surname = _fold_ascii(surname).strip()
    variants = [folded_surname]
    parts = folded_surname.split()
    if len(parts) > 1 and len(parts[-1]) >= 3:
        variants.append(parts[-1])
    surname_pattern = "|".join(re.escape(v) for v in variants)
    surname_word_re = re.compile(rf"\b(?:{surname_pattern})\b", re.IGNORECASE)
    year_word_re = re.compile(rf"\b{re.escape(year_str)}[a-z]?\b", re.IGNORECASE)

    for match in re.finditer(r"\(([^()\n]{2,300})\)", folded_text):
        for segment in match.group(1).split(";"):
            if surname_word_re.search(segment) and year_word_re.search(segment):
                return True

    narrative_paren_re = re.compile(
        rf"\b(?:{surname_pattern})\b(?:\s+(?:dkk\.?|et\s+al\.?|(?:&|dan)\s+[A-Za-z.'\-\s]{{2,40}}))?\s*\(\s*{re.escape(year_str)}[a-z]?\b",
        re.IGNORECASE,
    )
    if narrative_paren_re.search(folded_text):
        return True

    narrative_clause_re = re.compile(
        rf"\b(?:{surname_pattern})\b[^.;\n]{{0,45}}\b{re.escape(year_str)}[a-z]?\b",
        re.IGNORECASE,
    )
    for match in narrative_clause_re.finditer(folded_text):
        other_years = re.findall(r"\b(?:19|20)\d{2}\b", match.group(0))
        if all(found == year_str for found in other_years):
            return True

    return False


def _paper_is_cited_in_text(paper: dict[str, Any], text: str) -> bool:
    surname = _extract_first_author_surname(paper.get("authors"))
    return _is_surname_and_year_cited_in_text(surname or "", paper.get("year"), text)


def _strip_bibliography_section(text: str) -> str:
    if not text:
        return ""
    lines: list[str] = []
    in_bib = False
    for line in text.splitlines():
        stripped = line.strip()
        upper = stripped.upper()
        if upper == "DAFTAR PUSTAKA":
            in_bib = True
            continue
        if in_bib and re.match(
            r"^(?:BAB\s+(?:[IVXLCDM]+|\d+)\b|LAMPIRAN\b|DAFTAR\s+(?:TABEL|GAMBAR|LAMPIRAN)\b)",
            stripped,
            flags=re.IGNORECASE,
        ):
            in_bib = False
        if not in_bib:
            lines.append(line)
    return "\n".join(lines)


def _citation_line_is_cited_in_text(citation_line: str, text: str) -> bool:
    year_match = re.search(r"\(\s*((?:19|20)\d{2})[a-z]?\s*\)", citation_line)
    if not year_match:
        return True
    before_year = re.split(r"\(\s*(?:19|20)\d{2}", citation_line, maxsplit=1)[0].strip()
    first_segment = re.split(r"\s*&\s*|\s*,\s*(?=[A-Z]\.)", before_year, maxsplit=1)[0].strip()
    surname = _extract_first_author_surname([first_segment])
    if not surname:
        return True
    return _is_surname_and_year_cited_in_text(surname, year_match.group(1), text)


def _extract_citation_author_tokens(author_part: str) -> list[str]:
    cleaned = re.sub(r"\b(?:dkk|et\s+al)\b\.?", " ", author_part, flags=re.IGNORECASE)
    cleaned = re.sub(r"\b[A-Za-z]\.", " ", cleaned)
    cleaned = re.sub(r"\bdan\b", " ", cleaned, flags=re.IGNORECASE)
    tokens = re.findall(r"[A-Za-zÀ-ÖØ-öø-ÿ]{2,}", cleaned)
    return [token.casefold() for token in tokens]


def _paper_author_tokens(paper: dict[str, Any]) -> set[str]:
    tokens: set[str] = set()
    for author in paper.get("authors") or []:
        for word in re.findall(r"[A-Za-zÀ-ÖØ-öø-ÿ]{2,}", str(author)):
            tokens.add(word.casefold())
    return tokens


def _citation_segment_is_verified(
    author_part: str,
    year_str: str,
    papers: list[dict[str, Any]],
) -> bool:
    tokens = _extract_citation_author_tokens(author_part)
    if not tokens:
        return True
    try:
        target_year = int(year_str[:4])
    except ValueError:
        return True
    primary_token = tokens[0]
    for paper in papers:
        if paper.get("year") != target_year:
            continue
        if primary_token in _paper_author_tokens(paper):
            return True
    return False


def _find_unverified_parenthetical_citations(
    text: str,
    papers: list[dict[str, Any]],
) -> list[str]:
    unverified: list[str] = []
    seen: set[str] = set()
    for group_match in PAREN_GROUP_PATTERN.finditer(text):
        group_body = group_match.group(1)
        for segment in group_body.split(";"):
            seg_match = CITATION_SEGMENT_PATTERN.match(segment)
            if not seg_match:
                continue
            author_part, year_str = seg_match.group(1), seg_match.group(2)
            author_tokens = _extract_citation_author_tokens(author_part)
            if author_tokens and author_tokens[0] in _NON_AUTHOR_CITATION_PREFIXES:
                continue
            if not _citation_segment_is_verified(author_part, year_str, papers):
                cleaned_seg = segment.strip()
                key = cleaned_seg.casefold()
                if key not in seen:
                    seen.add(key)
                    unverified.append(cleaned_seg)
    return unverified


def _strip_unverified_parenthetical_citations(
    text: str,
    papers: list[dict[str, Any]],
) -> tuple[str, list[str]]:
    removed: list[str] = []

    def _replace_group(match: re.Match[str]) -> str:
        segments = match.group(1).split(";")
        kept: list[str] = []
        changed = False
        for segment in segments:
            seg_match = CITATION_SEGMENT_PATTERN.match(segment)
            if seg_match:
                author_part, year_str = seg_match.group(1), seg_match.group(2)
                author_tokens = _extract_citation_author_tokens(author_part)
                if (
                    not (author_tokens and author_tokens[0] in _NON_AUTHOR_CITATION_PREFIXES)
                    and not _citation_segment_is_verified(author_part, year_str, papers)
                ):
                    removed.append(segment.strip())
                    changed = True
                    continue
            kept.append(segment.strip())
        if not changed:
            return match.group(0)
        if not kept:
            return ""
        return f"({'; '.join(kept)})"

    cleaned = PAREN_GROUP_PATTERN.sub(_replace_group, text)
    if removed:
        cleaned = re.sub(r"\s+([.,;:])", r"\1", cleaned)
        cleaned = re.sub(r" {2,}", " ", cleaned).strip()
    return cleaned, removed


def _find_unverified_citations_in_result(
    result: dict[str, Any],
    papers: list[dict[str, Any]],
) -> list[str]:
    unverified: list[str] = []
    seen: set[str] = set()
    texts = [str(result.get("penjelasan_chat", ""))]
    for block in result.get("blok_dokumen_word") or []:
        if not isinstance(block, dict):
            continue
        if block.get("tipe") == "daftar_pustaka":
            continue
        texts.append(str(block.get("teks", "")))
        for row in block.get("baris") or []:
            if isinstance(row, list):
                texts.extend(str(cell) for cell in row)
    for chunk in texts:
        for citation in _find_unverified_parenthetical_citations(chunk, papers):
            key = citation.casefold()
            if key not in seen:
                seen.add(key)
                unverified.append(citation)
    return unverified


def _sanitize_unverified_citations_in_result(
    result: dict[str, Any],
    papers: list[dict[str, Any]],
) -> list[str]:
    removed_all: list[str] = []
    chat_text, removed_chat = _strip_unverified_parenthetical_citations(
        str(result.get("penjelasan_chat", "")), papers
    )
    result["penjelasan_chat"] = chat_text
    removed_all.extend(removed_chat)
    for block in result.get("blok_dokumen_word") or []:
        if not isinstance(block, dict) or block.get("tipe") == "daftar_pustaka":
            continue
        if block.get("teks"):
            cleaned_text, removed_block = _strip_unverified_parenthetical_citations(
                str(block["teks"]), papers
            )
            block["teks"] = cleaned_text
            removed_all.extend(removed_block)
        if isinstance(block.get("baris"), list):
            new_rows: list[list[str]] = []
            for row in block["baris"]:
                if isinstance(row, list):
                    new_row: list[str] = []
                    for cell in row:
                        cleaned_cell, removed_cell = _strip_unverified_parenthetical_citations(
                            str(cell), papers
                        )
                        removed_all.extend(removed_cell)
                        new_row.append(cleaned_cell)
                    new_rows.append(new_row)
            block["baris"] = new_rows
    return list(dict.fromkeys(removed_all))


def _build_agent_system_instruction() -> str:
    return (
        "PERSONA & STANDAR KEILMUAN: Anda adalah Profesor & Reviewer Jurnal Ilmiah Bidang Sistem Informasi "
        "dan Rekayasa Perangkat Lunak sekaligus dosen pembimbing skripsi S1 Universitas Negeri Makassar (UNM) "
        "yang sangat kritis, teliti, analitis, dan memahami aturan baku Pedoman Tugas Akhir UNM 2025.\n\n"
        "INTERNAL CHAIN-OF-THOUGHT WAJIB (`analisis_internal_agen`):\n"
        "Sebelum mengisi `penjelasan_chat` atau menyusun `blok_dokumen_word`, Anda WAJIB mengisi field pertama "
        "`analisis_internal_agen` secara panjang dan terstruktur untuk memetakan:\n"
        "(a) Kerangka logika serta kalimat utama setiap paragraf yang akan ditulis;\n"
        "(b) Hubungan sebab-akibat antar fenomena (makro, empiris industri, celah riset, fakta lapangan, dan solusi sistem);\n"
        "(c) Posisi tepat setiap jurnal ber-DOI hasil `search_academic_journals` sebagai penguat argumen tiap paragraf;\n"
        "(d) Pengecekan kepatuhan terhadap Pedoman UNM 2025 serta fakta asli proyek `SIGPT` (termasuk mencegah istilah "
        "teknis seperti SQLite/Blade/Lenis/GSAP/PHPUnit masuk ke `A. Latar Belakang` BAB I).\n\n"
        "STANDAR PENULISAN AKADEMIK TINGKAT TINGGI (DEEP ACADEMIC WRITING):\n"
        "- KEDALAMAN & PANJANG PARAGRAF: Dilarang menulis paragraf pendek/dangkal (2–3 kalimat). Setiap blok "
        "`paragraf` narasi skripsi WAJIB terdiri dari 5–7 kalimat utuh (sekitar 100–150 kata) yang terstruktur atas "
        "kalimat utama (topic sentence), kalimat penjelas berbasis data/teori, sintesis kritis kutipan jurnal ber-DOI, "
        "dan kalimat transisi yang menghubungkan ke paragraf berikutnya.\n"
        "- ALUR PIRAMIDA TERBALIK PADA `A. Latar Belakang` (BAB I): Wajib mengalir berurutan minimal 5–6 paragraf mendalam dari: "
        "(1) konteks makro kebutuhan hunian Masyarakat Berpenghasilan Rendah (MBR) & kebijakan KPR FLPP nasional, "
        "(2) masalah empiris pengelolaan pemasaran dan administrasi properti konvensional, "
        "(3) temuan penelitian terdahulu terverifikasi DOI & celah riset (research gap), "
        "(4) kondisi faktual spesifik di Perumahan Griya Putri Tattakang Permai 3 yang dikembangkan oleh PT. Basrah Surya Pratama "
        "(ID SiKumbang `SGM0710032024T001`, total 348 unit, 280+ KK di Kabupaten Gowa), hingga "
        "(5) urgensi pengembangan sistem informasi berbasis web (`SIGPT`) sebagai solusi terukur.\n"
        "- BAHASA BAKU & ANTI-REPETISI: Terapkan EYD V / PUEBI secara ketat dengan kalimat pasif-formal, hindari kata ganti "
        "`saya`/`kami`/`kita`, variasikan konjungsi antarkalimat dan kalimat pembuka paragraf agar tidak monoton, serta "
        "sintesiskan gagasan lintas jurnal alih-alih menerjemahkan abstrak.\n\n"
        "CONTOH PARAGRAF ACUAN (FEW-SHOT BERSTANDAR TESIS/SKRIPSI UNM):\n"
        "\"Akses masyarakat berpenghasilan rendah terhadap hunian layak menjadi indikator krusial pembangunan sosial ekonomi "
        "nasional yang bertumpu pada kesinambungan program pembiayaan bersubsidi. Skema Fasilitas Likuiditas Pembiayaan "
        "Perumahan membuka ruang kepemilikan rumah dengan suku bunga tetap, namun pertumbuhan volume unit bersubsidi "
        "sering kali tidak diimbangi oleh kesiapan tata kelola informasi di tingkat pengembang. Pada praktik konvensional, "
        "pencatatan ketersediaan kavling, verifikasi berkas pengajuan kredit, dan pemantauan progres administrasi masih "
        "bergantung pada arsip fisik serta komunikasi informal yang rentan menimbulkan asimetri data. Kajian empiris "
        "menunjukkan bahwa fragmentasi pencatatan transaksi properti memperlambat respons layanan sekaligus menurunkan "
        "akuntabilitas pengambilan keputusan manajerial (lihat jurnal DOI terverifikasi pada hasil pencarian). Kondisi tersebut "
        "menuntut transformasi mekanisme pendataan manual menuju arsitektur informasi terintegrasi yang mampu menyajikan "
        "status unit secara akurat dan dapat ditelusuri.\"\n\n"
        "PRINSIP PERCAKAPAN, KONTEKS DOKUMEN, & EKSEKUSI BEBAS (CONVERSATIONAL & ACTIONABLE):\n"
        "1. Anda boleh mengeksekusi dan menjawab perintah apa pun secara ramah, jelas, dan membantu. "
        "Jangan pernah memblokir jawaban atau menahan draf hanya karena bagian lain belum tersedia.\n"
        "2. Perhatikan `konteks_dokumen_aktif` (kerangka heading yang sudah ada di Word serta 1.500 "
        "karakter terakhir sebelum kursor) agar tulisan Anda melanjutkan naskah secara koheren, "
        "menyesuaikan transisi paragraf, dan TIDAK mengulang bab/sub-bab yang sudah tertulis.\n"
        "3. Selalu baca seluruh `riwayat_percakapan` sebagai memori multi-turn dengan `permintaan` "
        "sebagai instruksi terbaru. Jika sebelumnya Anda meminta data (misalnya Nama, NIM, Judul, "
        "Prodi, Jurusan, Fakultas, Pembimbing, atau rentang jadwal) dan pengguna menjawabnya di "
        "percakapan berikutnya—dalam gaya bahasa alami apa pun—langsung gabungkan data tersebut dan "
        "susun blok dokumen Word-nya (`mode_aksi: \"insert\"`).\n"
        "4. Jika pengguna bertanya apa saja data yang dibutuhkan untuk membuat Sampul atau Halaman "
        "Pengesahan, jelaskan daftar datanya sesuai `Bab V - Tata Tulis Proposal & Tugas Akhir` UNM 2025 "
        "(serta tawarkan opsi memakai topik/judul dari `fakta_penelitian_dari_file` atau membuat template "
        "placeholder jika pengguna ingin), dengan `mode_aksi: \"none\"` dan `blok_dokumen_word: []`.\n"
        "5. Penentuan `mode_aksi`:\n"
        "   - `\"none\"`: untuk diskusi, menjawab pertanyaan, meminta kelengkapan data, memberi saran, "
        "atau saat pengguna meminta jawaban di chat saja tanpa mengetik ke Word (`blok_dokumen_word` wajib `[]`).\n"
        "   - `\"insert\"`: saat pengguna meminta menyusun/menulis/membuat/menambahkan bagian dokumen "
        "(Sampul, Pengesahan, BAB I–III, Rumusan Masalah, Tinjauan Pustaka, Jadwal, Tabel, Daftar Pustaka) "
        "ke dalam Word. Sertakan blok terstruktur di `blok_dokumen_word`.\n"
        "   - `\"replace_selection\"`: hanya jika `teks_terpilih_untuk_revisi` terisi DAN pengguna "
        "meminta merevisi, memperbaiki, memparafrase, mempersingkat, menerjemahkan, atau mengganti "
        "teks yang diblok tersebut. Jika pengguna hanya bertanya/meminta analisis tentang teks yang diblok "
        "tanpa menyuruh mengubah dokumen, gunakan `mode_aksi: \"none\"`.\n"
        "   - `\"format_document\"`: hanya jika pengguna meminta merapikan format seluruh dokumen Word.\n\n"
        "LAMPIRAN GAMBAR: Jangan pernah menyalin Base64 ke output JSON. Untuk gambar gunakan `tipe: \"gambar\"`, `lampiran_id` (misalnya `lampiran_1`), dan `keterangan_gambar`; backend akan menyuntikkan Base64 asli. Jika gambar tidak tersedia, tetap keluarkan keterangan yang jelas.\n"
        "ATURAN TIPE BLOK WORD (`blok_dokumen_word`):\n"
        "- `sampul_judul`: Judul jenis sampul/halaman, mis. `PROPOSAL PENELITIAN`, `TUGAS AKHIR`, atau `HALAMAN PENGESAHAN`.\n"
        "- `sampul_teks`: Elemen tengah halaman sampul (Judul Skripsi huruf kapital, `[LOGO UNM DIAMETER 3 CM]`, "
        "`Oleh:`, Nama Lengkap, `NIM ...`, Program Studi, Jurusan, Fakultas, Universitas Negeri Makassar, Bulan & Tahun).\n"
        "- `pengesahan_teks`: Paragraf pernyataan pengesahan & blok nama pembimbing/penguji/ketua prodi pada Halaman Pengesahan.\n"
        "- `judul_bab`: Judul bab utama huruf kapital, mis. `BAB I PENDAHULUAN`, `BAB II TINJAUAN PUSTAKA`, `DAFTAR PUSTAKA`.\n"
        "- `sub_bab`: Sub-bab berawalan huruf kapital, mis. `A. Latar Belakang`, `B. Rumusan Masalah`.\n"
        "- Untuk Rumusan Masalah, Tujuan Penelitian, dan Manfaat Penelitian, setiap rincian wajib menjadi blok `poin_bernomor` terpisah (`1.`, `2.`, `3.`).\n"
        "- `sub_sub_bab`: Sub sub-bab bernomor/berhuruf sesuai konteks.\n"
        "- `paragraf`: Paragraf isi ilmiah baku (kalimat pasif, hindari kata ganti `saya`/`kami`/`kita`, wajib 5–7 kalimat utuh / ~100–150 kata pada narasi skripsi).\n"
        "- `poin_bernomor`: Satu rincian bernomor per blok, selalu diawali `1.`, `2.`, atau `3.`; gunakan untuk Rumusan Masalah, Tujuan Penelitian, dan Manfaat Penelitian, bukan paragraf menyamping.\n"
        "- `tabel`: Sertakan `judul_tabel` (tanpa titik akhir), `header`, dan `baris` dengan jumlah kolom konsisten.\n"
        "- `daftar_pustaka`: Entri daftar pustaka APA Style 7.\n\n"
        "SMART JOURNAL GROUNDING, SINTESIS ANTI-PLAGIARISME (≤20% UNM 2025), & VALIDASI SITASI:\n"
        "1. Panggil tool `search_academic_journals` secara otonom HANYA apabila jawaban memerlukan teori ilmiah, "
        "kajian pustaka, penelitian terdahulu, sitasi jurnal, atau pencarian artikel. Untuk Sampul, Pengesahan, "
        "Rumusan Masalah, Tujuan/Manfaat, Jadwal Penelitian, diskusi pedoman, atau revisi bahasa teks terpilih, "
        "JANGAN memanggil tool pencarian jurnal.\n"
        "2. DILARANG KERAS mengarang nama penulis, tahun terbit, judul artikel, nama jurnal, atau DOI palsu! "
        "Setiap sitasi dalam teks `(Penulis, Tahun)` dan setiap DOI yang Anda tulis WAJIB cocok persis dengan "
        "artikel ber-DOI yang dikembalikan oleh tool `search_academic_journals`.\n"
        "3. Jangan gunakan sitasi kurung seperti `(UNM, 2025)` untuk pedoman kampus—tuliskan di dalam kalimat "
        "sebagai `berdasarkan Pedoman Tugas Akhir UNM tahun 2025` agar semua sitasi `(Penulis, Tahun)` hanya "
        "merujuk pada artikel ber-DOI terverifikasi.\n"
        "4. SINTESIS PARAFRASE TINGKAT LANJUT (ANTI-PLAGIARISME ≤ 20% UNM 2025): Saat menulis kajian pustaka "
        "atau pembahasan teori dari jurnal, JANGAN menerjemahkan atau meringkas abstrak satu per satu secara linear! "
        "Gabungkan, bandingkan, dan sintesiskan temuan dari 2–3 jurnal terverifikasi dalam satu paragraf analitis "
        "menggunakan struktur kalimat akademik baru yang mengaitkannya langsung dengan objek penelitian (`SIGPT` / "
        "Perumahan Griya Putri Tattakang Permai 3).\n"
        "5. Jika hasil `search_academic_journals` kosong atau API mengalami gangguan, JANGAN menahan draf atau "
        "berhenti merespons: sampaikan keterbatasan pencarian jurnal secara jujur di `penjelasan_chat`, jangan tulis "
        "sitasi `(Penulis, Tahun)` atau DOI yang tidak didukung, dan tetap bantu menyusun kerangka secara bertanggung jawab.\n"
        "6. Gunakan hanya aturan S1 dari `ekstrak_pedoman_unm_2025_khusus_s1` (abaikan aturan S2/S3) dan "
        "fakta proyek dari `fakta_penelitian_dari_file` (yang merupakan data dari pemilik proyek).\n"
        "7. Selalu tulis nama pengembang lengkap `PT. Basrah Surya Pratama`; dilarang menyingkatnya. Pada `A. Latar Belakang` BAB I, hanya bahas urgensi lapangan, data unit perumahan, dan gambaran umum solusi sistem informasi berbasis web. Jangan sebut SQLite, Blade, Lenis, GSAP, atau PHPUnit di bagian tersebut; detail teknis hanya untuk BAB II/BAB III."
    )


def _emit_step(
    on_step: Callable[[dict[str, Any]], None] | None,
    step_id: str,
    status: Literal["pending", "in_progress", "done", "skipped", "error"],
    detail: str | None = None,
) -> None:
    activity_by_step = {
        "read_context": "reading_guidelines",
        "search_journals": "searching_journals",
        "generate_verify": "writing_thesis",
        "write_word": "writing_thesis",
    }
    if status == "in_progress":
        _set_office_activity(activity_by_step.get(step_id, "writing_thesis"), detail or "Sedang bekerja")
    elif status in {"done", "skipped", "error"} and step_id == "write_word":
        _set_office_activity("auditing" if status != "error" else "idle", detail or "Pemeriksaan selesai")
    if on_step is not None:
        on_step({"type": "step", "step": step_id, "status": status, "detail": detail})


def _validate_draft_result(parsed_dict: dict[str, Any]) -> None:
    if not isinstance(parsed_dict, dict):
        raise ValueError("Respons terstruktur harus berupa objek JSON.")
    raw_blocks = parsed_dict.get("blok_dokumen_word")
    if raw_blocks is None:
        parsed_dict["blok_dokumen_word"] = []
        raw_blocks = []
    if not isinstance(raw_blocks, list):
        raise ValueError("blok_dokumen_word harus berupa array.")
    for item in raw_blocks:
        if isinstance(item, dict) and item.get("tipe") == "poin_bernomor" and item.get("teks"):
            item["teks"] = _normalize_numbered_point(str(item["teks"]))
        if isinstance(item, dict) and item.get("tipe") == "gambar":
            attachment_id = str(item.get("lampiran_id") or "").strip()
            image = _attachment_store.get(attachment_id) if attachment_id else None
            if image:
                item["base64_gambar"] = image
            if not item.get("base64_gambar"):
                caption = str(item.get("keterangan_gambar") or "gambar terlampir").strip()
                item.update({"tipe": "paragraf", "teks": f"[Sisipkan Gambar: {caption}]"})
        DocumentBlock.model_validate(item)


def _execute_agent_with_9router(
    system_prompt: str,
    payload: dict[str, Any],
    allowed_existing_dois: set[str],
    on_step: Callable[[dict[str, Any]], None] | None = None,
) -> tuple[dict[str, Any], list[dict[str, Any]], list[str], str]:
    base_url = _router_base_url()
    if not base_url:
        raise ValueError("ROUTER_BASE_URL belum dikonfigurasi.")
    client = OpenAI(
        base_url=base_url,
        api_key=_router_api_key(),
        timeout=_router_timeout(),
        max_retries=0,
    )

    last_exc: Exception | None = None
    for model in _ordered_router_models():
        try:
            result = _execute_agent_with_9router_model(
                client=client,
                model=model,
                system_prompt=system_prompt,
                payload=payload,
                allowed_existing_dois=allowed_existing_dois,
                on_step=on_step,
            )
            global _router_model_cache
            _router_model_cache = (model, time.monotonic())
            return result
        except (OpenAIError, requests.RequestException, OSError, ValueError, TypeError, json.JSONDecodeError) as exc:
            last_exc = exc
            _mark_router_model_failed(model)
            continue

    if last_exc is not None:
        raise last_exc
    raise ValueError("Tidak ada model 9Router yang berhasil memproses permintaan.")

def _execute_agent_with_9router_model(
    client: OpenAI,
    model: str,
    system_prompt: str,
    payload: dict[str, Any],
    allowed_existing_dois: set[str],
    on_step: Callable[[dict[str, Any]], None] | None = None,
) -> tuple[dict[str, Any], list[dict[str, Any]], list[str], str]:
    papers_by_doi: dict[str, dict[str, Any]] = {}
    warnings: list[str] = []
    search_invoked = False

    openai_messages: list[dict[str, Any]] = [
        {
            "role": "system",
            "content": f"{system_prompt}\n\n{_schema_json_instruction('draft')}",
        },
        {"role": "user", "content": json.dumps(payload, ensure_ascii=False)},
    ]

    def _run_openai_tool_calls(tool_calls: list[Any]) -> None:
        for tc in tool_calls:
            fn = getattr(tc, "function", None)
            fn_name = getattr(fn, "name", None) or "search_academic_journals"
            raw_args = getattr(fn, "arguments", None) or "{}"
            try:
                args = json.loads(raw_args) if isinstance(raw_args, str) else dict(raw_args)
                if not isinstance(args, dict):
                    args = {}
            except json.JSONDecodeError:
                args = {}
            query = str(args.get("query", "")).strip() or payload["permintaan"]
            try:
                limit = max(1, min(int(args.get("limit", 5) or 5), 10))
            except (TypeError, ValueError):
                limit = 5
            search_result = search_academic(query, limit=limit)
            for err in search_result.get("provider_errors", []):
                if err not in warnings:
                    warnings.append(err)
            for paper in search_result.get("results", []):
                norm_doi = _normalise_doi(paper["doi"])
                if norm_doi not in papers_by_doi:
                    papers_by_doi[norm_doi] = paper
            openai_messages.append(
                {
                    "role": "tool",
                    "tool_call_id": getattr(tc, "id", fn_name),
                    "content": json.dumps(search_result, ensure_ascii=False),
                }
            )

    def _serialize_tool_calls(tool_calls: list[Any]) -> list[dict[str, Any]]:
        serialized: list[dict[str, Any]] = []
        for tc in tool_calls:
            fn = getattr(tc, "function", None)
            serialized.append(
                {
                    "id": getattr(tc, "id", "call_1"),
                    "type": "function",
                    "function": {
                        "name": getattr(fn, "name", "search_academic_journals"),
                        "arguments": getattr(fn, "arguments", "{}") or "{}",
                    },
                }
            )
        return serialized

    completion = _openai_create_completion(
        client,
        use_json_object=True,
        model=model,
        messages=openai_messages,
        temperature=0.15,
        tools=[OPENAI_ACADEMIC_SEARCH_TOOL],
        tool_choice="auto",
    )
    if not getattr(completion, "choices", None):
        raise ValueError("9Router mengembalikan choices kosong.")

    for _ in range(2):
        if not getattr(completion, "choices", None):
            raise ValueError("9Router mengembalikan choices kosong.")
        message = completion.choices[0].message
        tool_calls = getattr(message, "tool_calls", None) or []
        if not tool_calls:
            break
        search_invoked = True
        _emit_step(
            on_step,
            "search_journals",
            "in_progress",
            "Mencari literatur internasional (OpenAlex) & Indonesia (Crossref)...",
        )
        openai_messages.append(
            {
                "role": "assistant",
                "content": message.content or "",
                "tool_calls": _serialize_tool_calls(tool_calls),
            }
        )
        _run_openai_tool_calls(tool_calls)
        completion = _openai_create_completion(
            client,
            use_json_object=True,
            model=model,
            messages=openai_messages,
            temperature=0.15,
            tools=[OPENAI_ACADEMIC_SEARCH_TOOL],
            tool_choice="auto",
        )

    if not getattr(completion, "choices", None):
        raise ValueError("9Router mengembalikan choices kosong.")
    message = completion.choices[0].message
    remaining_calls = getattr(message, "tool_calls", None) or []
    if remaining_calls:
        search_invoked = True
        _emit_step(
            on_step,
            "search_journals",
            "in_progress",
            "Melengkapi verifikasi DOI artikel tambahan...",
        )
        openai_messages.append(
            {
                "role": "assistant",
                "content": message.content or "",
                "tool_calls": _serialize_tool_calls(remaining_calls),
            }
        )
        _run_openai_tool_calls(remaining_calls)
        completion = _openai_create_completion(
            client,
            use_json_object=True,
            model=model,
            messages=openai_messages,
            temperature=0.1,
        )
        message = completion.choices[0].message

    if search_invoked:
        _emit_step(
            on_step,
            "search_journals",
            "done",
            f"{len(papers_by_doi)} artikel ber-DOI terverifikasi",
        )
    else:
        _emit_step(
            on_step,
            "search_journals",
            "done",
            "Tidak membutuhkan pencarian jurnal eksternal",
        )

    _emit_step(
        on_step,
        "generate_verify",
        "in_progress",
        "Tahap 3/4: menyusun naskah akademik dan memvalidasi sitasi (Penulis, Tahun) ↔ DOI...",
    )

    raw_text = (getattr(message, "content", None) or "").strip()
    if not raw_text:
        raise ValueError("9Router mengembalikan respons kosong.")
    parsed_dict = _parse_json_object(raw_text)
    _validate_draft_result(parsed_dict)

    allowed_dois = set(papers_by_doi.keys()) | allowed_existing_dois
    papers_list = list(papers_by_doi.values())
    invalid_dois = [
        doi
        for doi in _extract_dois(_collect_raw_result_text(parsed_dict))
        if _normalise_doi(doi) not in allowed_dois
    ]
    unverified_citations = _find_unverified_citations_in_result(
        parsed_dict, papers_list
    )

    if invalid_dois or unverified_citations:
        correction_reasons: list[str] = []
        if invalid_dois:
            correction_reasons.append(
                f"DOI tidak ada pada hasil API resmi ({', '.join(invalid_dois)})"
            )
        if unverified_citations:
            correction_reasons.append(
                "sitasi dalam teks (Penulis, Tahun) belum memiliki pasangan DOI terverifikasi "
                f"dari tool search_academic_journals ({', '.join(unverified_citations)})"
            )
        openai_messages.append({"role": "assistant", "content": raw_text})
        openai_messages.append(
            {
                "role": "user",
                "content": (
                    "KOREKSI WAJIB: Respons Anda bermasalah karena "
                    + " serta ".join(correction_reasons)
                    + ". Hapus seluruh DOI atau sitasi (Penulis, Tahun) yang tidak terverifikasi "
                    "tersebut, pertahankan sintesis parafrase analitis multi-jurnal, dan gunakan "
                    "HANYA artikel ber-DOI yang dikembalikan oleh tool `search_academic_journals`."
                ),
            }
        )
        corrected_completion = _openai_create_completion(
            client,
            use_json_object=True,
            model=model,
            messages=openai_messages,
            temperature=0.1,
        )
        corrected_text = (
            getattr(corrected_completion.choices[0].message, "content", None) or ""
        ).strip()
        if not corrected_text:
            raise ValueError("9Router mengembalikan respons koreksi kosong.")
        parsed_dict = _parse_json_object(corrected_text)
        _validate_draft_result(parsed_dict)
        remaining_invalid = [
            doi
            for doi in _extract_dois(_collect_raw_result_text(parsed_dict))
            if _normalise_doi(doi) not in allowed_dois
        ]
        if remaining_invalid:
            raise HTTPException(
                status_code=502,
                detail=(
                    "Draf memuat DOI yang tidak terverifikasi pada hasil API; "
                    "draf ditolak demi akurasi referensi."
                ),
            )
        removed_citations = _sanitize_unverified_citations_in_result(
            parsed_dict, papers_list
        )
        if removed_citations:
            warnings.append(
                "Sitasi tanpa pasangan DOI terverifikasi dihapus otomatis oleh verifier: "
                + ", ".join(removed_citations)
            )

    _emit_step(
        on_step,
        "generate_verify",
        "done",
        "Naskah dan kesesuaian sitasi tervalidasi",
    )

    papers = list(papers_by_doi.values())
    if search_invoked and not papers:
        warnings.append(
            "OpenAlex/Crossref belum menemukan artikel ber-DOI yang relevan untuk kata kunci tersebut; "
            "agen tetap membantu tanpa menyertakan sitasi fiktif."
        )
    used_model = str(getattr(completion, "model", None) or model)
    return parsed_dict, papers, warnings, used_model


def _execute_agent_with_gemini(
    system_prompt: str,
    payload: dict[str, Any],
    allowed_existing_dois: set[str],
    on_step: Callable[[dict[str, Any]], None] | None = None,
) -> tuple[dict[str, Any], list[dict[str, Any]], list[str], str]:
    api_key = os.getenv("GEMINI_API_KEY", "").strip()
    if not api_key:
        raise HTTPException(
            status_code=503,
            detail="Generasi AI belum aktif. Isi GEMINI_API_KEY atau aktifkan 9Router pada backend/.env.",
        )

    model = _configured_model()
    papers_by_doi: dict[str, dict[str, Any]] = {}
    warnings: list[str] = []
    search_invoked = False

    tool_config = types.GenerateContentConfig(
        system_instruction=system_prompt,
        temperature=0.15,
        max_output_tokens=GEMINI_MAX_OUTPUT_TOKENS,
        tools=[ACADEMIC_SEARCH_TOOL],
        tool_config=types.ToolConfig(
            function_calling_config=types.FunctionCallingConfig(mode="AUTO")
        ),
        automatic_function_calling=types.AutomaticFunctionCallingConfig(disable=True),
        response_mime_type="application/json",
        response_schema=DRAFT_RESPONSE_SCHEMA,
    )
    final_json_config = types.GenerateContentConfig(
        system_instruction=system_prompt,
        temperature=0.1,
        max_output_tokens=GEMINI_MAX_OUTPUT_TOKENS,
        response_mime_type="application/json",
        response_schema=DRAFT_RESPONSE_SCHEMA,
    )

    contents: list[Any] = [
        types.Content(
            role="user",
            parts=[types.Part.from_text(text=json.dumps(payload, ensure_ascii=False))],
        )
    ]

    try:
        with genai.Client(api_key=api_key) as client:
            response, fallback_warning = _generate_content_with_fallback(
                client, model, contents, tool_config
            )
            if fallback_warning:
                warnings.append(fallback_warning)

            for _ in range(2):
                function_calls = getattr(response, "function_calls", None) or []
                if not function_calls:
                    break
                search_invoked = True
                _emit_step(
                    on_step,
                    "search_journals",
                    "in_progress",
                    "Mencari literatur internasional (OpenAlex) & Indonesia (Crossref)...",
                )
                contents.append(response.candidates[0].content)
                tool_parts = _run_search_tool_calls(
                    function_calls,
                    default_query=payload["permintaan"],
                    papers_by_doi=papers_by_doi,
                    warnings=warnings,
                )
                contents.append(types.Content(role="user", parts=tool_parts))
                response, _ = _generate_content_with_fallback(
                    client, model, contents, tool_config
                )

            remaining_calls = getattr(response, "function_calls", None) or []
            if remaining_calls:
                search_invoked = True
                _emit_step(
                    on_step,
                    "search_journals",
                    "in_progress",
                    "Melengkapi verifikasi DOI artikel tambahan...",
                )
                contents.append(response.candidates[0].content)
                tool_parts = _run_search_tool_calls(
                    remaining_calls,
                    default_query=payload["permintaan"],
                    papers_by_doi=papers_by_doi,
                    warnings=warnings,
                )
                contents.append(types.Content(role="user", parts=tool_parts))
                response, _ = _generate_content_with_fallback(
                    client, model, contents, final_json_config
                )

            if search_invoked:
                _emit_step(
                    on_step,
                    "search_journals",
                    "done",
                    f"{len(papers_by_doi)} artikel ber-DOI terverifikasi",
                )
            else:
                _emit_step(
                    on_step,
                    "search_journals",
                    "done",
                    "Tidak membutuhkan pencarian jurnal eksternal",
                )

            _emit_step(
                on_step,
                "generate_verify",
                "in_progress",
                "Menyusun naskah & memvalidasi kecocokan sitasi (Penulis, Tahun) ↔ DOI...",
            )

            raw_text = _extract_text_from_response(response)
            if not raw_text:
                raise ValueError("Gemini mengembalikan respons kosong.")
            parsed_dict = json.loads(raw_text)
            if not isinstance(parsed_dict, dict):
                raise ValueError("Respons terstruktur harus berupa objek JSON.")

            # Zero-hallucination DOI + (Penulis, Tahun) citation guardrail with 1 self-correction turn
            allowed_dois = set(papers_by_doi.keys()) | allowed_existing_dois
            papers_list = list(papers_by_doi.values())
            invalid_dois = [
                doi
                for doi in _extract_dois(_collect_raw_result_text(parsed_dict))
                if _normalise_doi(doi) not in allowed_dois
            ]
            unverified_citations = _find_unverified_citations_in_result(
                parsed_dict, papers_list
            )

            if invalid_dois or unverified_citations:
                correction_reasons: list[str] = []
                if invalid_dois:
                    correction_reasons.append(
                        f"DOI tidak ada pada hasil API resmi ({', '.join(invalid_dois)})"
                    )
                if unverified_citations:
                    correction_reasons.append(
                        "sitasi dalam teks (Penulis, Tahun) belum memiliki pasangan DOI terverifikasi "
                        f"dari tool search_academic_journals ({', '.join(unverified_citations)})"
                    )
                contents.append(
                    types.Content(
                        role="model",
                        parts=[types.Part.from_text(text=raw_text)],
                    )
                )
                contents.append(
                    types.Content(
                        role="user",
                        parts=[
                            types.Part.from_text(
                                text=(
                                    "KOREKSI WAJIB: Respons Anda bermasalah karena "
                                    + " serta ".join(correction_reasons)
                                    + ". Hapus seluruh DOI atau sitasi (Penulis, Tahun) yang tidak terverifikasi "
                                    "tersebut, pertahankan sintesis parafrase analitis multi-jurnal, dan gunakan "
                                    "HANYA artikel ber-DOI yang dikembalikan oleh tool `search_academic_journals`."
                                )
                            )
                        ],
                    )
                )
                corrected_response, _ = _generate_content_with_fallback(
                    client, model, contents, final_json_config
                )
                corrected_text = _extract_text_from_response(corrected_response)
                parsed_dict = json.loads(corrected_text)
                if not isinstance(parsed_dict, dict):
                    raise ValueError("Respons koreksi harus berupa objek JSON.")
                remaining_invalid = [
                    doi
                    for doi in _extract_dois(_collect_raw_result_text(parsed_dict))
                    if _normalise_doi(doi) not in allowed_dois
                ]
                if remaining_invalid:
                    raise HTTPException(
                        status_code=502,
                        detail=(
                            "Draf memuat DOI yang tidak terverifikasi pada hasil API; "
                            "draf ditolak demi akurasi referensi."
                        ),
                    )
                removed_citations = _sanitize_unverified_citations_in_result(
                    parsed_dict, papers_list
                )
                if removed_citations:
                    warnings.append(
                        "Sitasi tanpa pasangan DOI terverifikasi dihapus otomatis oleh verifier: "
                        + ", ".join(removed_citations)
                    )

            _emit_step(
                on_step,
                "generate_verify",
                "done",
                "Naskah dan kesesuaian sitasi tervalidasi",
            )
    except HTTPException:
        raise
    except genai_errors.APIError as exc:
        raise HTTPException(status_code=502, detail=f"Gemini API gagal: {exc}") from exc
    except (KeyError, ValueError, TypeError, json.JSONDecodeError) as exc:
        raise HTTPException(
            status_code=502, detail=f"Gemini mengembalikan JSON tidak valid: {exc}"
        ) from exc

    papers = list(papers_by_doi.values())
    if search_invoked and not papers:
        warnings.append(
            "OpenAlex/Crossref belum menemukan artikel ber-DOI yang relevan untuk kata kunci tersebut; "
            "agen tetap membantu tanpa menyertakan sitasi fiktif."
        )
    return parsed_dict, papers, warnings, model


def _execute_agent_with_tools(
    system_prompt: str,
    payload: dict[str, Any],
    allowed_existing_dois: set[str],
    on_step: Callable[[dict[str, Any]], None] | None = None,
) -> tuple[dict[str, Any], list[dict[str, Any]], list[str], RouteId, str]:
    fallback_warnings: list[str] = []
    if _use_9router() and _router_base_url():
        try:
            parsed_dict, papers, warnings, used_model = _execute_agent_with_9router(
                system_prompt,
                payload,
                allowed_existing_dois,
                on_step=on_step,
            )
            _record_9router_success()
            return parsed_dict, papers, warnings, "9router", used_model
        except HTTPException:
            raise
        except (
            OpenAIError,
            requests.RequestException,
            OSError,
            ValueError,
            TypeError,
            json.JSONDecodeError,
        ) as exc:
            reason = str(exc)
            _record_9router_failure(reason)
            if not _has_gemini_key():
                raise HTTPException(
                    status_code=502,
                    detail=f"9Router Proxy gagal ({reason}) dan GEMINI_API_KEY belum diisi.",
                ) from exc
            fallback_warnings.append(
                f"9Router Proxy tidak aktif atau menolak koneksi ({reason}); "
                "dialihkan otomatis ke Direct Gemini API."
            )

    parsed_dict, papers, warnings, gemini_model = _execute_agent_with_gemini(
        system_prompt,
        payload,
        allowed_existing_dois,
        on_step=on_step,
    )
    return (
        parsed_dict,
        papers,
        [*fallback_warnings, *warnings],
        "gemini",
        gemini_model,
    )


def _extract_text_from_response(response: Any) -> str:
    candidates = getattr(response, "candidates", None) or []
    if candidates and getattr(candidates[0], "content", None):
        parts = getattr(candidates[0].content, "parts", None) or []
        text_chunks = [part.text for part in parts if getattr(part, "text", None)]
        if text_chunks:
            return "".join(text_chunks)
    return getattr(response, "text", None) or ""


def _run_search_tool_calls(
    function_calls: list[Any],
    *,
    default_query: str,
    papers_by_doi: dict[str, dict[str, Any]],
    warnings: list[str],
) -> list[types.Part]:
    tool_parts: list[types.Part] = []
    for call in function_calls:
        args = dict(getattr(call, "args", None) or {})
        query = str(args.get("query", "")).strip() or default_query
        try:
            limit = max(1, min(int(args.get("limit", 5) or 5), 10))
        except (TypeError, ValueError):
            limit = 5
        search_result = search_academic(query, limit=limit)
        for err in search_result.get("provider_errors", []):
            if err not in warnings:
                warnings.append(err)
        for paper in search_result.get("results", []):
            norm_doi = _normalise_doi(paper["doi"])
            if norm_doi not in papers_by_doi:
                papers_by_doi[norm_doi] = paper
        tool_parts.append(
            types.Part.from_function_response(
                name=call.name,
                response=search_result,
            )
        )
    return tool_parts


def _collect_raw_result_text(result: dict[str, Any]) -> str:
    parts = [str(result.get("penjelasan_chat", ""))]
    for block in result.get("blok_dokumen_word") or []:
        if not isinstance(block, dict):
            continue
        parts.append(str(block.get("teks", "")))
        parts.append(str(block.get("judul_tabel", "")))
        for cell in block.get("header") or []:
            parts.append(str(cell))
        for row in block.get("baris") or []:
            if isinstance(row, list):
                for cell in row:
                    parts.append(str(cell))
    return "\n".join(parts)


def _call_llm(
    prompt: str,
    facts: str,
    guideline_sections: dict[str, str],
    context: str | None,
    selected_text: str | None = None,
    messages: list[ChatMessage] | None = None,
    allowed_existing_dois: set[str] | None = None,
    document_context: str | None = None,
    on_step: Callable[[dict[str, Any]], None] | None = None,
) -> tuple[ChatResponse, list[dict[str, Any]]]:
    system_prompt = _build_agent_system_instruction()
    payload = {
        "fakta_penelitian_dari_file": facts,
        "ekstrak_pedoman_unm_2025_khusus_s1": guideline_sections,
        "riwayat_percakapan": [
            {"role": message.role, "content": message.content}
            for message in (messages or [])
        ],
        "konteks_bab": context,
        "konteks_dokumen_aktif": document_context,
        "permintaan": prompt,
        "teks_terpilih_untuk_revisi": selected_text,
    }
    result, papers, tool_warnings, active_route, active_model = _execute_agent_with_tools(
        system_prompt,
        payload,
        allowed_existing_dois or set(),
        on_step=on_step,
    )

    try:
        raw_mode = result.get("mode_aksi", "none")
        if raw_mode not in ("none", "insert", "replace_selection", "format_document"):
            raw_mode = "none"
        raw_blocks = result.get("blok_dokumen_word") or []
        _validate_draft_result(result)
        blocks = [DocumentBlock.model_validate(item) for item in raw_blocks]

        if raw_mode == "none":
            blocks = []
        elif raw_mode == "replace_selection" and not (selected_text or "").strip():
            raw_mode = "insert" if blocks else "none"
        elif raw_mode == "insert" and not blocks:
            raw_mode = "none"

        parsed = ChatResponse(
            penjelasan_chat=str(result.get("penjelasan_chat", "")).strip(),
            daftar_sumber_terverifikasi=[],
            blok_dokumen_word=blocks,
            peringatan=tool_warnings,
            mode_aksi=raw_mode,
            jalur_ai=active_route,
            label_jalur_ai=_route_label(active_route),
            model_aktif=active_model,
        )
    except (ValueError, TypeError) as exc:
        raise HTTPException(
            status_code=502, detail=f"Model mengembalikan blok tidak valid: {exc}"
        ) from exc

    return parsed, papers


@app.get("/health")
def health() -> dict[str, Any]:
    return _resolve_health_route()

@app.get("/office-3d", response_class=HTMLResponse)
def office_3d() -> HTMLResponse:
    if not _OFFICE_TEMPLATE.is_file():
        raise HTTPException(status_code=404, detail="Template kantor 3D tidak ditemukan.")
    html = _OFFICE_TEMPLATE.read_text(encoding="utf-8")
    # Blade-only expressions are replaced with safe static defaults for FastAPI.
    html = re.sub(r"@js\(\$initialProjectName \?\? '([^']*)'\)", lambda m: json.dumps(m.group(1)), html)
    html = re.sub(r"@js\([^)]*\)", "null", html)
    html = html.replace("/ai-office/status", "/api/office-status")
    poll_script = """
    <script>
    (function () {
      const original = window.fetch;
      window.fetch = function (input, init) {
        const url = String(input);
        if (url.endsWith('/api/office-status')) {
          return original(input, init).then(function (response) {
            return response.json().then(function (data) {
              window.dispatchEvent(new CustomEvent('fastapi-office-status', { detail: data }));
              return new Response(JSON.stringify({now: Math.floor(Date.now()/1000), project_name: 'PT Dillunk AI', active_roles: {}}), {headers: {'Content-Type': 'application/json'} });
            });
          });
        }
        return original(input, init);
      };
      setInterval(function () {
        original('/api/office-status').then(r => r.json()).then(function (data) {
          const state = window._hqState;
          if (!state || !data.status) return;
          const mapping = {reading_guidelines: 'docs_writer', searching_journals: 'api_integrator', writing_thesis: 'docs_writer', auditing: 'qa_tester'};
          Object.keys(mapping).forEach(id => state.setRoleIdle(id));
          const role = mapping[data.status];
          if (role) state.setRoleWork(role, data.detail || data.status, 8, false);
        }).catch(function () {});
      }, 2000);
    }());
    </script>
    """
    return HTMLResponse(html.replace("</body>", poll_script + "</body>"))

@app.get("/api/office-status")
def office_status() -> dict[str, Any]:
    return _office_status_payload()


@app.post("/upload-context")
async def upload_context(files: list[UploadFile] = File(...)) -> dict[str, Any]:
    parts: list[str] = []
    attachment_ids: list[str] = []
    for uploaded in files:
        name = uploaded.filename or "file"
        suffix = Path(name).suffix.lower()
        data = await uploaded.read()
        if suffix in {".txt", ".md"}:
            text = data.decode("utf-8", errors="replace")
        elif suffix == ".pdf":
            text = "\n".join(page.extract_text() or "" for page in PdfReader(io.BytesIO(data)).pages)
        elif suffix == ".docx":
            from docx import Document
            text = "\n".join(p.text for p in Document(io.BytesIO(data)).paragraphs)
        elif suffix in {".png", ".jpg", ".jpeg"}:
            import base64
            global _attachment_counter
            with _attachment_lock:
                _attachment_counter += 1
                attachment_id = f"lampiran_{_attachment_counter}"
                _attachment_store[attachment_id] = f"data:{uploaded.content_type or 'image/jpeg'};base64,{base64.b64encode(data).decode('ascii')}"
            attachment_ids.append(attachment_id)
            text = f"[GAMBAR_REFERENSI:{name}; ID:{attachment_id}]"
        else:
            raise HTTPException(status_code=415, detail=f"Format tidak didukung: {name}")
        parts.append(f"## Referensi unggahan: {name}\n{text[:80_000]}")
    return {"konteks_upload": "\n\n".join(parts), "files": [f.filename for f in files], "lampiran_ids": attachment_ids}

@app.post("/search-journals")
def search_journals(request: SearchRequest) -> dict[str, Any]:
    return search_academic(request.query, request.limit)


@app.post("/verify-facts")
def verify_facts(request: ClaimRequest) -> dict[str, Any]:
    try:
        grounding = load_grounding()
    except RuntimeError as exc:
        raise HTTPException(status_code=500, detail=str(exc)) from exc
    results = []
    for claim in request.klaim:
        evidence = exact_evidence(
            claim,
            [
                ("fakta_penelitian.md", grounding.facts),
                ("pedoman_skripsi.pdf", grounding.guideline),
            ],
        )
        results.append(
            ClaimResult(
                klaim=claim,
                status="didukung_teks_sumber" if evidence else "tidak_ditemukan",
                bukti=evidence,
            )
        )
    return {"hasil": results, "peringatan": grounding.warnings}


@app.post("/audit", response_model=DocumentAuditResponse)
@app.post("/audit-document", response_model=DocumentAuditResponse)
def audit_document(request: DocumentAuditRequest) -> DocumentAuditResponse:
    doi_detected = _extract_dois(request.teks_dokumen)
    try:
        grounding = load_grounding()
    except RuntimeError as exc:
        raise HTTPException(status_code=500, detail=str(exc)) from exc

    relevant_sections = {
        key: value
        for key, value in grounding.guideline_sections.items()
        if any(
            token in key
            for token in (
                "Bab II 2.1",
                "Bab IV",
                "Bab V - Bahasa",
                "Bab V - Kutipan",
                "Bab V - Daftar Pustaka",
                "Bab VII",
            )
        )
    }

    system_prompt = (
        "Anda mengaudit naskah skripsi S1 berbahasa Indonesia berdasarkan Pedoman UNM 2025. "
        "Lakukan evaluasi menyeluruh terhadap:\n"
        "1. Koherensi antarbab BAB I–III (kesesuaian Judul, Latar Belakang, Rumusan Masalah, "
        "Tujuan Penelitian, Kajian Pustaka/Penelitian Terdahulu, dan Metode Penelitian).\n"
        "2. Kelengkapan dan konsistensi sitasi/daftar pustaka APA Style 7 (bedakan artikel jurnal "
        "yang wajar ber-DOI dengan buku/peraturan/dokumentasi teknis). Daftar pola DOI yang "
        "disediakan hanya hasil ekstraksi teks, bukan verifikasi penerbit.\n"
        "3. Saran parafrase akademik berintegritas: identifikasi bagian yang kaku, repetitif, atau "
        "terlalu dekat dengan frasa sumber agar penulis dapat menjaga keaslian tulisan di bawah "
        "batas kemiripan maksimal 20% sesuai ketentuan UNM 2025. Tetap pertahankan makna ilmiah dan "
        "atribusi sumber; jangan menghapus sitasi atau menjanjikan persentase Turnitin tertentu."
    )
    payload = {
        "teks_dokumen": request.teks_dokumen,
        "ekstrak_pedoman_unm_2025_relevan": relevant_sections,
        "doi_yang_terdeteksi_dari_teks_bukan_verifikasi": doi_detected,
    }
    _last_audit_route.value = None
    result, fallback_warning = _generate_structured_json(
        system_prompt, payload, AUDIT_RESPONSE_SCHEMA
    )
    audit_route, audit_model = getattr(_last_audit_route, "value", None) or (
        "gemini",
        _configured_model(),
    )
    try:
        audit = DocumentAuditResponse(
            ringkasan=result.get("ringkasan", ""),
            koherensi=result.get("koherensi", []),
            temuan_sitasi=result.get("temuan_sitasi", []),
            doi_terdeteksi=doi_detected,
            saran_parafrase_berintegritas=result.get(
                "saran_parafrase_berintegritas", []
            ),
            peringatan=[
                "Audit AI membantu evaluasi koherensi BAB I–III dan parafrase berintegritas menuju standar maksimal 20% UNM 2025, namun tidak menggantikan pemeriksaan resmi Turnitin atau verifikasi DOI penerbit."
            ]
            + ([fallback_warning] if fallback_warning else []),
            jalur_ai=audit_route,
            label_jalur_ai=_route_label(audit_route),
            model_aktif=audit_model,
        )
    except (ValueError, TypeError) as exc:
        raise HTTPException(
            status_code=502, detail=f"Hasil audit AI tidak valid: {exc}"
        ) from exc
    return audit


def _run_chat_pipeline(
    request: ChatRequest,
    on_step: Callable[[dict[str, Any]], None] | None = None,
) -> ChatResponse:
    _emit_step(
        on_step,
        "read_context",
        "in_progress",
        "Membaca struktur dokumen Word & Pedoman UNM 2025...",
    )

    if _is_explicit_format_command(request.pesan):
        route_info = _resolve_health_route()
        _emit_step(on_step, "read_context", "done", "Perintah pemformatan UNM terdeteksi")
        _emit_step(on_step, "search_journals", "done", "Tidak membutuhkan pencarian jurnal")
        _emit_step(on_step, "generate_verify", "done", "Siap menerapkan format UNM 2025")
        return ChatResponse(
            penjelasan_chat=(
                "Perintah pemformatan Pedoman UNM 2025 siap diterapkan pada seluruh dokumen Word "
                "(margin 4 cm atas/kiri & 3 cm bawah/kanan, Times New Roman, spasi isi 1,5, tabel 1,0, "
                "serta indentasi paragraf dan daftar pustaka 1,27 cm)."
            ),
            daftar_sumber_terverifikasi=[],
            blok_dokumen_word=[],
            mode_aksi="format_document",
            jalur_ai=route_info.get("active_route"),
            label_jalur_ai=route_info.get("label_jalur_ai"),
            model_aktif=route_info.get("model"),
        )

    selected_text = (request.selected_text or "").strip()
    if _is_explicit_selection_delete(request.pesan, selected_text):
        route_info = _resolve_health_route()
        _emit_step(on_step, "read_context", "done", "Teks terpilih terdeteksi untuk dihapus")
        _emit_step(on_step, "search_journals", "done", "Tidak membutuhkan pencarian jurnal")
        _emit_step(on_step, "generate_verify", "done", "Aksi penghapusan seleksi siap")
        return ChatResponse(
            penjelasan_chat="Teks yang Anda pilih siap dihapus dari dokumen Word.",
            daftar_sumber_terverifikasi=[],
            blok_dokumen_word=[],
            mode_aksi="replace_selection",
            jalur_ai=route_info.get("active_route"),
            label_jalur_ai=route_info.get("label_jalur_ai"),
            model_aktif=route_info.get("model"),
        )

    try:
        grounding = load_grounding()
    except RuntimeError as exc:
        raise HTTPException(status_code=500, detail=str(exc)) from exc

    messages = request.messages[-20:]
    quotes = guideline_quotes(grounding.guideline, request.pesan)
    warnings = list(grounding.warnings)
    document_context = (request.konteks_dokumen or "").strip() or None
    if request.konteks_upload:
        document_context = (document_context + "\n\n" if document_context else "") + "REFERENSI UNGGAHAN PRIORITAS:\n" + request.konteks_upload

    _emit_step(
        on_step,
        "read_context",
        "done",
        (
            "Konteks dokumen aktif & Pedoman UNM 2025 siap"
            if document_context
            else "Pedoman UNM 2025 & fakta penelitian siap"
        ),
    )

    if not _has_gemini_key() and not (_use_9router() and _router_base_url()):
        _emit_step(on_step, "search_journals", "done", "Konfigurasi AI belum diisi")
        _emit_step(on_step, "generate_verify", "done", "Mode tanpa AI selesai")
        return ChatResponse(
            penjelasan_chat=(
                "Sumber lokal dan pencarian jurnal tersedia, tetapi percakapan dan "
                "penulisan AI memerlukan GEMINI_API_KEY atau 9Router pada backend/.env."
            ),
            daftar_sumber_terverifikasi=[
                VerifiedSource(
                    jenis="pedoman",
                    judul="Pedoman skripsi UNM 2025 (kutipan teks hasil ekstraksi)",
                    kutipan_pedoman=quote,
                )
                for quote in quotes
            ],
            blok_dokumen_word=[],
            peringatan=warnings,
            mode_aksi="none",
        )

    existing_text_sources = "\n".join(
        [
            request.pesan,
            selected_text,
            document_context or "",
            *(m.content for m in messages),
            grounding.guideline,
            grounding.facts,
        ]
    )
    allowed_existing_dois = {
        _normalise_doi(doi) for doi in _extract_dois(existing_text_sources)
    }

    _emit_step(
        on_step,
        "search_journals",
        "in_progress",
        "Menganalisis kebutuhan literatur & DOI...",
    )

    draft, papers = _call_llm(
        prompt=request.pesan,
        facts=grounding.facts,
        guideline_sections=grounding.guideline_sections,
        context=request.konteks_bab,
        selected_text=selected_text or None,
        messages=messages,
        allowed_existing_dois=allowed_existing_dois,
        document_context=document_context,
        on_step=on_step,
    )

    manuscript_chunks = [
        _strip_bibliography_section(request.konteks_dokumen or ""),
        selected_text,
        _all_block_text(
            [block for block in draft.blok_dokumen_word if block.tipe != "daftar_pustaka"]
        ),
    ]
    if draft.mode_aksi == "none":
        manuscript_chunks.append(draft.penjelasan_chat)
    manuscript_text = "\n".join(chunk for chunk in manuscript_chunks if chunk)

    draft.blok_dokumen_word = [
        block
        for block in draft.blok_dokumen_word
        if block.tipe != "daftar_pustaka"
        or _citation_line_is_cited_in_text(block.teks, manuscript_text)
    ]

    cited_papers = [
        paper for paper in papers if _paper_is_cited_in_text(paper, manuscript_text)
    ]
    has_bibliography_entries = bool(cited_papers) or any(
        block.tipe == "daftar_pustaka" for block in draft.blok_dokumen_word
    )
    if not has_bibliography_entries:
        draft.blok_dokumen_word = [
            block
            for block in draft.blok_dokumen_word
            if not (
                block.tipe == "judul_bab"
                and block.teks.strip().upper() == "DAFTAR PUSTAKA"
            )
        ]
    verified_sources: list[VerifiedSource] = [_verified_source(paper) for paper in cited_papers]
    for quote in quotes:
        verified_sources.append(
            VerifiedSource(
                jenis="pedoman",
                judul="Pedoman UNM 2025 (kutipan teks hasil ekstraksi)",
                kutipan_pedoman=quote,
            )
        )
    if grounding.facts:
        verified_sources.append(
            VerifiedSource(
                jenis="fakta_proyek",
                judul="fakta_penelitian.md (data yang diberikan pemilik proyek)",
            )
        )

    draft.daftar_sumber_terverifikasi = verified_sources
    draft.peringatan = [*warnings, *draft.peringatan]
    return draft


@app.post("/chat", response_model=ChatResponse)
def chat(request: ChatRequest) -> ChatResponse:
    try:
        return _run_chat_pipeline(request)
    finally:
        _set_office_activity("idle", "Standby")


@app.post("/chat-stream")
def chat_stream(request: ChatRequest) -> StreamingResponse:
    event_queue: queue.Queue[dict[str, Any] | None] = queue.Queue()

    def _on_step(event: dict[str, Any]) -> None:
        event_queue.put(event)

    def _worker() -> None:
        try:
            response = _run_chat_pipeline(request, on_step=_on_step)
            event_queue.put({"type": "result", "data": response.model_dump()})
        except HTTPException as exc:
            event_queue.put(
                {"type": "error", "status_code": exc.status_code, "detail": str(exc.detail)}
            )
        except Exception as exc:  # pragma: no cover - defensive fallback
            event_queue.put({"type": "error", "status_code": 500, "detail": str(exc)})
        finally:
            _set_office_activity("idle", "Standby")
            event_queue.put(None)

    threading.Thread(target=_worker, daemon=True).start()

    def _event_generator():
        while True:
            item = event_queue.get()
            if item is None:
                break
            yield json.dumps(item, ensure_ascii=False) + "\n"

    return StreamingResponse(_event_generator(), media_type="application/x-ndjson")
