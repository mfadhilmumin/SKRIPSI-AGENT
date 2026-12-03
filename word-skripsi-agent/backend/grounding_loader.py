"""Load project facts and S1-specific extracts from the UNM 2025 guide."""

from dataclasses import dataclass
from pathlib import Path
import re

from pypdf import PdfReader
from pypdf.errors import PdfReadError


PROJECT_ROOT = Path(__file__).resolve().parents[1]
REFERENCE_DIR = PROJECT_ROOT / "data_referensi"
FACTS_PATH = REFERENCE_DIR / "fakta_penelitian.md"
GUIDE_PATH = REFERENCE_DIR / "pedoman_skripsi.pdf"
MAX_SOURCE_CHARS = 70_000
PAGE_MARKER = re.compile(r"\[\[PDF_PAGE:(\d+)\]\]")


@dataclass(frozen=True)
class Grounding:
    facts: str
    guideline_sections: dict[str, str]
    warnings: list[str]

    @property
    def guideline(self) -> str:
        return "\n\n".join(self.guideline_sections.values())


def _page_for_position(document: str, position: int) -> tuple[int, str] | None:
    markers = list(PAGE_MARKER.finditer(document, 0, position))
    if not markers:
        return None
    marker = markers[-1]
    next_marker = PAGE_MARKER.search(document, marker.end())
    end = next_marker.start() if next_marker else len(document)
    return int(marker.group(1)), document[marker.end() : end]


def _extract_range(
    document: str,
    start_pattern: str,
    end_pattern: str,
    *,
    required_page_text: str | None = None,
    after: int = 0,
) -> tuple[str, str] | None:
    for start in re.finditer(start_pattern, document[after:], flags=re.IGNORECASE):
        start_position = after + start.start()
        page = _page_for_position(document, start_position)
        if page is None:
            continue
        if (
            required_page_text
            and required_page_text.casefold() not in page[1].casefold()
        ):
            continue

        content_start = after + start.end()
        end = re.search(
            end_pattern,
            document[content_start:],
            flags=re.IGNORECASE,
        )
        if not end:
            continue
        content_end = content_start + end.start()
        excerpt = document[start_position:content_end]
        page_numbers = [
            int(match.group(1)) for match in PAGE_MARKER.finditer(excerpt)
        ]
        if page[0] not in page_numbers:
            page_numbers.insert(0, page[0])
        clean_excerpt = PAGE_MARKER.sub("", excerpt).strip()
        clean_excerpt = re.sub(r"-\s*\n\s*(?=\w)", "", clean_excerpt)
        clean_excerpt = re.sub(r"[ \t]+\n", "\n", clean_excerpt)
        page_range = (
            f"PDF p. {min(page_numbers)}"
            if min(page_numbers) == max(page_numbers)
            else f"PDF pp. {min(page_numbers)}-{max(page_numbers)}"
        )
        return clean_excerpt, page_range
    return None


def _slice_text(text: str, start_pattern: str, end_pattern: str) -> str | None:
    start = re.search(start_pattern, text, flags=re.IGNORECASE)
    if not start:
        return None
    end = re.search(end_pattern, text[start.end() :], flags=re.IGNORECASE)
    if not end:
        return text[start.start() :].strip()
    return text[start.start() : start.end() + end.start()].strip()


def _section_label(title: str, page_range: str) -> str:
    return f"{title} ({page_range})"


_CACHE_KEY: tuple[str, float | None, str, float | None] | None = None
_CACHE_VALUE: Grounding | None = None


def _file_mtime(path: Path) -> float | None:
    try:
        return path.stat().st_mtime if path.is_file() else None
    except OSError:
        return None


def load_grounding() -> Grounding:
    global _CACHE_KEY, _CACHE_VALUE
    cache_key = (
        str(FACTS_PATH),
        _file_mtime(FACTS_PATH),
        str(GUIDE_PATH),
        _file_mtime(GUIDE_PATH),
    )
    if _CACHE_KEY == cache_key and _CACHE_VALUE is not None:
        return _CACHE_VALUE

    warnings: list[str] = []
    if FACTS_PATH.is_file():
        facts = FACTS_PATH.read_text(encoding="utf-8")[:MAX_SOURCE_CHARS]
    else:
        facts = ""
        warnings.append("File fakta_penelitian.md tidak ditemukan.")

    sections: dict[str, str] = {}
    if not GUIDE_PATH.is_file():
        warnings.append("PDF pedoman_skripsi.pdf belum tersedia.")
        result = Grounding(facts=facts, guideline_sections=sections, warnings=warnings)
        _CACHE_KEY = cache_key
        _CACHE_VALUE = result
        return result

    try:
        reader = PdfReader(str(GUIDE_PATH))
        document = "\n".join(
            f"\n[[PDF_PAGE:{page_number}]]\n{page.extract_text() or ''}"
            for page_number, page in enumerate(reader.pages, start=1)
        )
    except (OSError, ValueError, PdfReadError) as exc:
        raise RuntimeError(f"Gagal membaca PDF pedoman: {exc}") from exc

    bab_ii_s1 = _extract_range(
        document,
        r"2\.1\.?\s+Ketentuan\s+Seminar\s+Proposal\s+Skripsi",
        r"2\.2\.?\s+Ketentuan\s+Seminar\s+Proposal\s+Tesis",
        required_page_text="Persyaratan Akademik",
    )
    if bab_ii_s1:
        bab_ii_text, bab_ii_pages = bab_ii_s1
        sections[
            _section_label("Bab II 2.1 - Ketentuan Seminar Proposal S1 (Batas Plagiarisme 20%)", bab_ii_pages)
        ] = bab_ii_text

    proposal = _extract_range(
        document,
        r"4\.1\.1\.?\s*Sistematika\s+Proposal\s+Skripsi",
        r"4\.1\.2\.?\s*Penulisan\s+Proposal",
        required_page_text="Sistematika penulisan proposal terdiri",
    )
    if proposal:
        proposal_text, proposal_pages = proposal
        proposal_rnd = _slice_text(
            proposal_text,
            r"d\)\s*Penelitian\s+Pengembangan\s*\(Research\s*&\s*Development\)",
            r"Magister\s+\(S2\)|e\)\s*Penelitian\s+Desain",
        )
        if proposal_rnd:
            sections[
                _section_label("Bab IV - Proposal S1 - Penelitian Pengembangan (R&D)", proposal_pages)
            ] = proposal_rnd

        prototype = _slice_text(
            proposal_text,
            r"f\)\s*Penelitian\s+Prototipe",
            r"$",
        )
        if prototype:
            sections[
                _section_label(
                    "Bab IV - Proposal S1 - Penelitian Prototipe (bukan sistematika tugas akhir final)",
                    proposal_pages,
                )
            ] = prototype
        else:
            warnings.append("Bagian Prototipe pada sistematika proposal S1 tidak ditemukan.")

    proposal_writing = _extract_range(
        document,
        r"4\.1\.2\.?\s+Penulisan\s+Proposal",
        r"B\.\s+Magister\s+\(S2\)\s+dan\s+Doktor\s+\(S3\)",
        required_page_text="Bagian awal mencakup halaman sampul",
    )
    if proposal_writing:
        prop_write_text, prop_write_pages = proposal_writing
        sections[
            _section_label("Bab IV 4.1.2 - Penulisan Proposal S1", prop_write_pages)
        ] = prop_write_text

    final_thesis = _extract_range(
        document,
        r"4\.2\.1\s+Sistematika\s+Tugas\s+Akhir",
        r"4\.2\.3\.?\s*Penulisan\s+Tugas\s+Akhir",
        required_page_text="Sistematika penulisan Tugas Akhir terdiri",
    )
    if final_thesis:
        final_text, final_pages = final_thesis
        rnd = _slice_text(
            final_text,
            r"Penelitian\s+Pengembangan\s*\(Research\s*&\s*Development\)",
            r"Penelitian\s+(?:Kualitatif|Subjek\s+Tunggal|Metode\s+Gabungan|Survei|Survey|Murni)\b",
        )
        if rnd:
            sections[
                _section_label("Bab IV - Sistematika Tugas Akhir S1 - R&D", final_pages)
            ] = rnd
        else:
            warnings.append("Bagian R&D pada sistematika Tugas Akhir Bab IV tidak ditemukan.")
    else:
        warnings.append("Sistematika Tugas Akhir Bab IV tidak ditemukan pada PDF.")

    bab_v = _extract_range(
        document,
        r"BAB\s+V\s+BAHASA\s+DAN\s+TATA\s+TULIS",
        r"BAB\s+VI\s+PELAKSANAAN\s+UJIAN\s+TUGAS\s+AKHIR",
        required_page_text="Tugas Akhir (TA) ditulis",
    )
    if bab_v:
        bab_v_text, bab_v_pages = bab_v
        subsection_patterns = [
            (
                "Bab V - Bahasa",
                r"5\.1\.?\s+Ketentuan\s+Umum\s+dan\s+Bahasa",
                r"5\.2\.?\s+Tata\s+Tulis",
            ),
            (
                "Bab V - Tata Tulis Proposal & Tugas Akhir (Sampul, Halaman Judul, Pengesahan)",
                r"5\.2\.2\.?\s+Tata\s+Tulis\s+Proposal\s+dan\s+Tugas\s+Akhir",
                r"5\.2\.4\.?\s+Teknik\s+Pengetikan",
            ),
            (
                "Bab V - Teknik Pengetikan",
                r"5\.2\.4\.?\s+Teknik\s+Pengetikan",
                r"5\.2\.5\.?\s+Penomoran",
            ),
            (
                "Bab V - Penomoran",
                r"5\.2\.5\.?\s+Penomoran",
                r"5\.2\.6\.?\s+Penyajian\s+Tabel\s+dan\s+Gambar",
            ),
            (
                "Bab V - Penyajian Tabel dan Gambar",
                r"5\.2\.6\.?\s+Penyajian\s+Tabel\s+dan\s+Gambar",
                r"5\.2\.7\.?\s+Kutipan\s+Pustaka",
            ),
            (
                "Bab V - Kutipan Pustaka",
                r"5\.2\.7\.?\s+Kutipan\s+Pustaka",
                r"5\.2\.8\.?\s+Penulisan\s+Daftar\s+Pustaka",
            ),
            (
                "Bab V - Daftar Pustaka",
                r"5\.2\.8\.?\s+Penulisan\s+Daftar\s+Pustaka",
                r"$",
            ),
        ]
        for title, start_pattern, end_pattern in subsection_patterns:
            excerpt = _slice_text(bab_v_text, start_pattern, end_pattern)
            if excerpt:
                sections[_section_label(title, bab_v_pages)] = excerpt
            else:
                warnings.append(f"Bagian {title} tidak ditemukan pada PDF.")
    else:
        warnings.append("Bab V Bahasa dan Tata Tulis tidak ditemukan pada PDF.")

    ethics = _extract_range(
        document,
        r"7\.2\.?\s+Etika\s+Penggunaan\s+Generatif\s+AI",
        r"7\.3\.?\s+Publikasi\s+Program\s+Sarjana\s+Terapan/Sarjana",
        required_page_text="Penggunaan Generatif AI (GenAI) telah banyak dilakukan",
    )
    if ethics:
        ethics_text, ethics_pages = ethics
        sections[
            _section_label("Bab VII 7.2 - Etika Penggunaan Generatif AI", ethics_pages)
        ] = ethics_text
    else:
        warnings.append("Sub-bab Bab VII 7.2 Etika Penggunaan Generatif AI tidak ditemukan.")

    if sections and sum(len(value) for value in sections.values()) > MAX_SOURCE_CHARS:
        warnings.append(
            "Ekstrak pedoman S1 melebihi batas konteks dan dipotong; periksa PDF."
        )
        remaining = MAX_SOURCE_CHARS
        limited_sections: dict[str, str] = {}
        for key, value in sections.items():
            if remaining <= 0:
                break
            limited_sections[key] = value[:remaining]
            remaining -= len(limited_sections[key])
        sections = limited_sections

    result = Grounding(facts=facts, guideline_sections=sections, warnings=warnings)
    _CACHE_KEY = cache_key
    _CACHE_VALUE = result
    return result


def guideline_quotes(text: str, query: str, limit: int = 3) -> list[str]:
    """Return exact extracted rule blocks with query-term overlap."""
    ignored_terms = {
        "apakah",
        "aturan",
        "asli",
        "bahasa",
        "bagaimana",
        "bab",
        "buat",
        "cari",
        "cek",
        "dalam",
        "dan",
        "dari",
        "dengan",
        "di",
        "ini",
        "ke",
        "mengenai",
        "mohon",
        "pada",
        "pedoman",
        "perumahan",
        "kpr",
        "flpp",
        "skripsi",
        "serta",
        "sistem",
        "informasi",
        "tentang",
        "tolong",
        "untuk",
        "atau",
        "jurnal",
        "artikel",
        "referensi",
        "sumber",
        "inggris",
        "indonesia",
        "lainnya",
        "yang",
    }
    terms = {
        term.casefold()
        for term in re.findall(r"[\w-]{4,}", query, flags=re.UNICODE)
        if term.casefold() not in ignored_terms
    }
    blocks = re.split(r"(?m)(?=^\s*\d+(?:\.\d+)*\.?\s+[A-Z])", text)
    if len(blocks) == 1:
        blocks = re.split(r"(?<=[.!?])\s+|\n+", text)

    ranked_blocks = []
    for index, block in enumerate(blocks):
        quote = re.sub(r"\s+", " ", block).strip()
        if not quote:
            continue
        lowered_quote = quote.casefold()
        matches = sum(
            bool(
                re.search(
                    rf"(?<!\w){re.escape(term)}(?!\w)",
                    lowered_quote,
                    flags=re.UNICODE,
                )
            )
            for term in terms
        )
        if matches:
            ranked_blocks.append((matches, index, quote))
    ranked_blocks.sort(key=lambda result: (-result[0], result[1]))
    return [quote for _, _, quote in ranked_blocks[:limit]]


def exact_evidence(claim: str, sources: list[tuple[str, str]]) -> str | None:
    """Find a source containing a normalized claim; this is not fact-checking."""
    normalize = lambda value: re.sub(r"\s+", " ", value).strip().casefold()
    normalized_claim = normalize(claim)
    if not normalized_claim:
        return None
    for label, source in sources:
        normalized_source = normalize(source)
        if normalized_claim in normalized_source:
            return f"{label}: {claim.strip()}"
    return None
