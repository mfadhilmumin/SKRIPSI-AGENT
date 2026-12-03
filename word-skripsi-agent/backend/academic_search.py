"""Search public academic metadata APIs in parallel (international OpenAlex + Indonesian Crossref)."""

from concurrent.futures import ThreadPoolExecutor
import os
import re
from typing import Any

import requests


OPENALEX_URL = "https://api.openalex.org/works"
CROSSREF_URL = "https://api.crossref.org/works"

_ID_TO_EN_PHRASES: tuple[tuple[str, str], ...] = (
    ("perumahan subsidi", "subsidized housing"),
    ("rumah subsidi", "subsidized housing"),
    ("layanan pengaduan warga", "resident complaint management system"),
    ("pengaduan warga", "resident complaint service"),
    ("layanan pengaduan", "complaint management service"),
    ("sistem informasi", "information system"),
    ("berbasis web", "web-based"),
    ("pelayanan publik", "public service"),
    ("kualitas layanan", "service quality"),
    ("kualitas pelayanan", "service quality"),
    ("kepuasan pelanggan", "customer satisfaction"),
    ("kepuasan pengguna", "user satisfaction"),
    ("kepuasan warga", "resident satisfaction"),
    ("kpr flpp", "subsidized mortgage housing finance"),
    ("flpp", "housing finance subsidy"),
    ("kpr", "mortgage"),
    ("perumahan", "housing"),
    ("pengaduan", "complaint"),
    ("warga", "resident"),
    ("masyarakat", "community"),
    ("penjualan", "sales"),
    ("pemasaran", "marketing"),
    ("manajemen", "management"),
    ("pengelolaan", "management"),
    ("evaluasi", "evaluation"),
    ("pengujian", "testing"),
    ("keamanan", "security"),
    ("autentikasi", "authentication"),
    ("transparansi", "transparency"),
    ("efektivitas", "effectiveness"),
    ("digitalisasi", "digitalization"),
    ("properti", "real estate"),
    ("konstruksi", "construction"),
    ("perancangan", "design"),
    ("pengembangan", "development"),
    ("prototipe", "prototype"),
    ("usabilitas", "usability"),
    ("basis data", "database"),
)

_EN_TO_ID_PHRASES: tuple[tuple[str, str], ...] = (
    ("subsidized housing", "perumahan subsidi"),
    ("information system", "sistem informasi"),
    ("information systems", "sistem informasi"),
    ("complaint management", "pengelolaan pengaduan"),
    ("complaint service", "layanan pengaduan"),
    ("web-based", "berbasis web"),
    ("public service", "pelayanan publik"),
    ("service quality", "kualitas pelayanan"),
    ("customer satisfaction", "kepuasan pelanggan"),
    ("user satisfaction", "kepuasan pengguna"),
    ("housing finance", "pembiayaan perumahan"),
    ("real estate", "properti"),
    ("housing", "perumahan"),
    ("mortgage", "KPR"),
    ("complaint", "pengaduan"),
    ("resident", "warga"),
    ("transparency", "transparansi"),
    ("usability", "usabilitas"),
    ("testing", "pengujian"),
)

_NOISE_WORDS = {
    "tolong",
    "carikan",
    "cari",
    "buatkan",
    "buat",
    "susun",
    "tuliskan",
    "tulis",
    "jurnal",
    "artikel",
    "referensi",
    "literatur",
    "kajian",
    "pustaka",
    "tinjauan",
    "teori",
    "penelitian",
    "terdahulu",
    "tentang",
    "mengenai",
    "untuk",
    "pada",
    "yang",
    "dan",
    "atau",
    "di",
    "ke",
    "dari",
    "dalam",
    "dengan",
    "secara",
    "asli",
    "berdoi",
    "doi",
    "sigpt",
}


def _abstract_from_inverted_index(index: dict[str, list[int]] | None) -> str:
    if not index:
        return ""
    positions = [
        (position, word)
        for word, offsets in index.items()
        for position in offsets
    ]
    return " ".join(word for _, word in sorted(positions))


def _clean_abstract(value: str) -> str:
    cleaned = re.sub(r"<[^>]+>", " ", value).replace("&amp;", "&")
    return re.sub(r"\s+", " ", cleaned).strip()


def _doi(value: str | None) -> str | None:
    if not value:
        return None
    cleaned = re.sub(r"^https?://(dx\.)?doi\.org/", "", value.strip(), flags=re.I)
    return cleaned or None


def _openalex_record(item: dict[str, Any]) -> dict[str, Any] | None:
    doi = _doi(item.get("doi"))
    if not doi:
        return None
    authors = [
        author.get("author", {}).get("display_name", "")
        for author in item.get("authorships", [])
    ]
    source = (item.get("primary_location") or {}).get("source") or {}
    return {
        "title": item.get("title") or "Judul tidak tersedia",
        "authors": [name for name in authors if name],
        "year": item.get("publication_year"),
        "journal": source.get("display_name"),
        "doi": doi,
        "url": f"https://doi.org/{doi}",
        "abstract": _abstract_from_inverted_index(item.get("abstract_inverted_index")),
        "provider": "OpenAlex",
    }


def _crossref_record(item: dict[str, Any]) -> dict[str, Any] | None:
    doi = _doi(item.get("DOI"))
    if not doi:
        return None
    authors = [
        " ".join(part for part in (author.get("given"), author.get("family")) if part)
        for author in item.get("author", [])
    ]
    date_parts = (
        (item.get("published-print") or item.get("published-online") or {})
        .get("date-parts", [[]])[0]
    )
    container = item.get("container-title") or []
    abstract = _clean_abstract(item.get("abstract", ""))
    return {
        "title": (item.get("title") or ["Judul tidak tersedia"])[0],
        "authors": [name for name in authors if name],
        "year": date_parts[0] if date_parts else None,
        "journal": container[0] if container else None,
        "doi": doi,
        "url": f"https://doi.org/{doi}",
        "abstract": abstract,
        "provider": "Crossref",
    }


def _clean_query(query: str) -> str:
    cleaned = re.sub(r"[\r\n\t]+", " ", query)
    cleaned = re.sub(r"[?!:;\"'`]+", " ", cleaned)
    cleaned = re.sub(r"\s+", " ", cleaned).strip()
    return cleaned[:220]


def _translate_phrases(text: str, mapping: tuple[tuple[str, str], ...]) -> str:
    translated = text
    for source, target in mapping:
        translated = re.sub(
            rf"\b{re.escape(source)}\b",
            target,
            translated,
            flags=re.IGNORECASE,
        )
    return re.sub(r"\s+", " ", translated).strip()


def _dedupe_tokens(text: str) -> str:
    tokens = text.split()
    kept: list[str] = []
    seen: set[str] = set()
    for token in tokens:
        norm = token.casefold()
        if norm in seen:
            continue
        seen.add(norm)
        kept.append(token)
    return " ".join(kept)[:180]


def _build_bilingual_queries(query: str) -> tuple[str, str]:
    cleaned = _clean_query(query)
    if not cleaned:
        return "", ""

    filtered_tokens = [
        token
        for token in cleaned.split()
        if token.casefold() not in _NOISE_WORDS and not token.isdigit()
    ]
    core_query = " ".join(filtered_tokens) if len(filtered_tokens) >= 2 else cleaned

    international_raw = _translate_phrases(core_query, _ID_TO_EN_PHRASES)
    indonesian_raw = _translate_phrases(core_query, _EN_TO_ID_PHRASES)

    international_query = _dedupe_tokens(international_raw) or cleaned
    indonesian_query = _dedupe_tokens(indonesian_raw) or cleaned
    return international_query, indonesian_query


def _search_openalex(
    query: str,
    *,
    per_page: int,
    headers: dict[str, str],
    timeout: float,
) -> tuple[list[dict[str, Any]], str | None]:
    mailto = os.getenv("OPENALEX_MAILTO")
    params: dict[str, Any] = {
        "search": query,
        "per-page": per_page,
        "select": (
            "id,doi,title,authorships,publication_year,primary_location,"
            "abstract_inverted_index"
        ),
    }
    if mailto:
        params["mailto"] = mailto

    try:
        response = requests.get(
            OPENALEX_URL, params=params, headers=headers, timeout=timeout
        )
        response.raise_for_status()
        records = [
            record
            for item in response.json().get("results", [])
            if (record := _openalex_record(item)) is not None
        ]
        return records, None
    except (requests.RequestException, ValueError) as exc:
        return [], f"OpenAlex: {exc}"


def _search_crossref(
    query: str,
    *,
    rows: int,
    headers: dict[str, str],
    timeout: float,
) -> tuple[list[dict[str, Any]], str | None]:
    try:
        response = requests.get(
            CROSSREF_URL,
            params={"query.bibliographic": query, "rows": rows},
            headers=headers,
            timeout=timeout,
        )
        response.raise_for_status()
        records = [
            record
            for item in response.json().get("message", {}).get("items", [])
            if (record := _crossref_record(item)) is not None
        ]
        return records, None
    except (requests.RequestException, ValueError) as exc:
        return [], f"Crossref: {exc}"


def _merge_balanced_records(
    openalex_records: list[dict[str, Any]],
    crossref_records: list[dict[str, Any]],
    limit: int,
) -> list[dict[str, Any]]:
    by_doi: dict[str, dict[str, Any]] = {}
    openalex_order: list[str] = []
    crossref_order: list[str] = []

    def _add(record: dict[str, Any], target_order: list[str]) -> None:
        if not record.get("journal"):
            return
        key = record["doi"].casefold()
        existing = by_doi.get(key)
        if existing is None:
            by_doi[key] = dict(record)
            target_order.append(key)
            return
        if not existing.get("abstract") and record.get("abstract"):
            existing["abstract"] = record["abstract"]
        if not existing.get("authors") and record.get("authors"):
            existing["authors"] = record["authors"]
        if not existing.get("year") and record.get("year"):
            existing["year"] = record["year"]

    # Prioritise records with abstracts within each provider bucket
    for record in sorted(
        openalex_records, key=lambda item: bool(item.get("abstract")), reverse=True
    ):
        _add(record, openalex_order)
    for record in sorted(
        crossref_records, key=lambda item: bool(item.get("abstract")), reverse=True
    ):
        _add(record, crossref_order)

    merged: list[dict[str, Any]] = []
    max_len = max(len(openalex_order), len(crossref_order), 0)
    for index in range(max_len):
        if index < len(openalex_order):
            merged.append(by_doi[openalex_order[index]])
        if index < len(crossref_order):
            merged.append(by_doi[crossref_order[index]])
        if len(merged) >= limit:
            break
    return merged[:limit]


def search_academic(query: str, limit: int = 5) -> dict[str, Any]:
    cleaned_query = _clean_query(query)
    if len(cleaned_query) < 2:
        return {
            "query": query,
            "queries_used": {"international": query, "indonesian": query},
            "results": [],
            "provider_errors": [],
        }

    international_query, indonesian_query = _build_bilingual_queries(cleaned_query)
    timeout = float(os.getenv("ACADEMIC_SEARCH_TIMEOUT", "15"))
    headers = {"User-Agent": "WordSkripsiAgent/1.0 (academic metadata lookup)"}
    fetch_size = min(max(limit * 2, 6), 15)

    with ThreadPoolExecutor(max_workers=2) as executor:
        openalex_future = executor.submit(
            _search_openalex,
            international_query,
            per_page=fetch_size,
            headers=headers,
            timeout=timeout,
        )
        crossref_future = executor.submit(
            _search_crossref,
            indonesian_query,
            rows=fetch_size,
            headers=headers,
            timeout=timeout,
        )
        openalex_records, openalex_error = openalex_future.result()
        crossref_records, crossref_error = crossref_future.result()

    errors = [err for err in (openalex_error, crossref_error) if err]
    unique = _merge_balanced_records(openalex_records, crossref_records, limit)
    return {
        "query": cleaned_query,
        "queries_used": {
            "international": international_query,
            "indonesian": indonesian_query,
        },
        "results": unique,
        "provider_errors": errors,
    }
