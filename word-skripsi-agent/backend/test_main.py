import asyncio
import json
import os
import unittest
from types import SimpleNamespace
from unittest.mock import patch

from fastapi import HTTPException

import academic_search
import grounding_loader
import main


class AgentActionTests(unittest.TestCase):
    def setUp(self) -> None:
        env_patcher = patch.dict(os.environ, {"USE_9ROUTER": "false"})
        env_patcher.start()
        self.addCleanup(env_patcher.stop)
        main._last_9router_failure = None
        self.grounding = SimpleNamespace(
            facts="Nama sistem: SIGPT.",
            guideline="",
            guideline_sections={},
            warnings=[],
        )

    def test_format_command_returns_local_word_action(self) -> None:
        with patch("main.load_grounding") as load_grounding:
            response = main.chat(main.ChatRequest(pesan="Rapikan Format UNM"))

        self.assertEqual(response.mode_aksi, "format_document")
        load_grounding.assert_not_called()

    def test_format_question_does_not_trigger_local_format_shortcut(self) -> None:
        draft = main.ChatResponse(
            penjelasan_chat="Margin UNM 2025 adalah 4 cm atas/kiri dan 3 cm bawah/kanan.",
            daftar_sumber_terverifikasi=[],
            blok_dokumen_word=[],
            mode_aksi="none",
        )
        with (
            patch("main.load_grounding", return_value=self.grounding),
            patch("main.guideline_quotes", return_value=[]),
            patch("main._call_llm", return_value=(draft, [])) as call_llm,
            patch.dict(os.environ, {"GEMINI_API_KEY": "test-key"}),
        ):
            response = main.chat(
                main.ChatRequest(pesan="Bagaimana aturan format margin dokumen UNM?")
            )

        call_llm.assert_called_once()
        self.assertEqual(response.mode_aksi, "none")

    def test_cover_question_calls_conversational_agent_without_blocking(self) -> None:
        draft = main.ChatResponse(
            penjelasan_chat=(
                "Untuk membuat Sampul Proposal UNM 2025, data yang dibutuhkan meliputi "
                "Judul Skripsi, Nama, NIM, Program Studi, Jurusan, Fakultas, serta Bulan dan Tahun."
            ),
            daftar_sumber_terverifikasi=[],
            blok_dokumen_word=[],
            mode_aksi="none",
        )
        with (
            patch("main.load_grounding", return_value=self.grounding) as load_grounding,
            patch("main.guideline_quotes", return_value=[]),
            patch("main._call_llm", return_value=(draft, [])) as call_llm,
            patch.dict(os.environ, {"GEMINI_API_KEY": "test-key"}),
        ):
            response = main.chat(
                main.ChatRequest(
                    pesan="mulai lah dari membuat sampul sesuai panduan, data apa saja yang kamu butuhkan"
                )
            )

        load_grounding.assert_called_once()
        call_llm.assert_called_once()
        self.assertEqual(response.mode_aksi, "none")
        self.assertEqual(response.peringatan, [])
        self.assertIn("Judul", response.penjelasan_chat)

    def test_cover_followup_natural_language_inserts_cover_blocks(self) -> None:
        history = [
            main.ChatMessage(
                role="user",
                content="mulai lah dari membuat sampul sesuai panduan, data apa saja yang kamu butuhkan",
            ),
            main.ChatMessage(
                role="assistant",
                content="Silakan kirim Nama, NIM, Judul, Prodi, Jurusan, Fakultas, dan Tahun.",
            ),
        ]
        user_data = (
            "Nama saya Andi Saputra, NIM 210209501001, Prodi PTIK, "
            "Jurusan Teknik Informatika dan Komputer, Fakultas Teknik, Desember 2026."
        )
        draft = main.ChatResponse(
            penjelasan_chat="Halaman sampul proposal UNM telah disusun.",
            daftar_sumber_terverifikasi=[],
            blok_dokumen_word=[
                main.DocumentBlock(tipe="sampul_judul", teks="PROPOSAL PENELITIAN"),
                main.DocumentBlock(
                    tipe="sampul_teks",
                    teks="RANCANG BANGUN SISTEM INFORMASI GRIYA PUTRI TATTAKANG",
                ),
            ],
            mode_aksi="insert",
        )
        with (
            patch("main.load_grounding", return_value=self.grounding),
            patch("main.guideline_quotes", return_value=[]),
            patch("main._call_llm", return_value=(draft, [])) as call_llm,
            patch.dict(os.environ, {"GEMINI_API_KEY": "test-key"}),
        ):
            response = main.chat(
                main.ChatRequest(pesan=user_data, messages=history)
            )

        self.assertEqual(response.mode_aksi, "insert")
        self.assertEqual(response.blok_dokumen_word[0].tipe, "sampul_judul")
        self.assertEqual(call_llm.call_args.kwargs["messages"], history)

    def test_selected_text_is_forwarded_even_without_revision_keyword(self) -> None:
        draft = main.ChatResponse(
            penjelasan_chat="Kalimat terpilih telah diperhalus.",
            daftar_sumber_terverifikasi=[],
            blok_dokumen_word=[
                main.DocumentBlock(tipe="paragraf", teks="Versi yang lebih akademis.")
            ],
            mode_aksi="replace_selection",
        )
        with (
            patch("main.load_grounding", return_value=self.grounding),
            patch("main.guideline_quotes", return_value=[]),
            patch("main._call_llm", return_value=(draft, [])) as call_llm,
            patch.dict(os.environ, {"GEMINI_API_KEY": "test-key"}),
        ):
            response = main.chat(
                main.ChatRequest(
                    pesan="Buat teks yang saya blok ini lebih akademis dan singkat.",
                    selected_text="Sistem ini sangat bagus sekali untuk dipakai warga.",
                )
            )

        self.assertEqual(
            call_llm.call_args.kwargs["selected_text"],
            "Sistem ini sangat bagus sekali untuk dipakai warga.",
        )
        self.assertEqual(response.mode_aksi, "replace_selection")

    def test_explicit_selection_delete_does_not_call_gemini(self) -> None:
        with patch("main._call_llm") as call_llm:
            response = main.chat(
                main.ChatRequest(
                    pesan="Hapus bagian terpilih ini",
                    selected_text="Teks yang dipilih.",
                )
            )

        self.assertEqual(response.mode_aksi, "replace_selection")
        self.assertEqual(response.blok_dokumen_word, [])
        call_llm.assert_not_called()

    def test_autonomous_tool_call_runs_search_academic_and_populates_sources(self) -> None:
        paper = {
            "title": "Housing Information Systems",
            "authors": ["Jane Doe"],
            "year": 2024,
            "journal": "Journal of Systems",
            "doi": "10.1234/housing.2024",
            "abstract": "Study on subsidy housing portals.",
            "provider": "OpenAlex",
        }
        tool_call_response = SimpleNamespace(
            function_calls=[
                SimpleNamespace(
                    name="search_academic_journals",
                    args={"query": "housing information system", "limit": 2},
                )
            ],
            candidates=[SimpleNamespace(content=SimpleNamespace(parts=[]))],
        )
        final_payload = {
            "mode_aksi": "insert",
            "penjelasan_chat": "Berikut kajian pustaka berbasis jurnal ber-DOI.",
            "blok_dokumen_word": [
                {
                    "tipe": "paragraf",
                    "teks": "Menurut Doe (2024), portal perumahan membantu transparansi (https://doi.org/10.1234/housing.2024).",
                    "judul_tabel": "",
                    "header": [],
                    "baris": [],
                }
            ],
        }
        final_response = SimpleNamespace(
            function_calls=[],
            candidates=[
                SimpleNamespace(
                    content=SimpleNamespace(
                        parts=[SimpleNamespace(text=json.dumps(final_payload))]
                    )
                )
            ],
            text=json.dumps(final_payload),
        )
        with (
            patch("main.load_grounding", return_value=self.grounding),
            patch("main.guideline_quotes", return_value=[]),
            patch(
                "main._generate_content_with_fallback",
                side_effect=[(tool_call_response, None), (final_response, None)],
            ),
            patch(
                "main.search_academic",
                return_value={"query": "housing information system", "results": [paper], "provider_errors": []},
            ) as search_mock,
            patch.dict(os.environ, {"GEMINI_API_KEY": "test-key"}),
        ):
            response = main.chat(
                main.ChatRequest(pesan="Buatkan kajian pustaka tentang sistem informasi perumahan")
            )

        search_mock.assert_called_once_with("housing information system", limit=2)
        self.assertEqual(response.mode_aksi, "insert")
        self.assertEqual(response.daftar_sumber_terverifikasi[0].doi, "10.1234/housing.2024")

    def test_empty_search_result_does_not_block_draft_or_response(self) -> None:
        tool_call_response = SimpleNamespace(
            function_calls=[
                SimpleNamespace(
                    name="search_academic_journals",
                    args={"query": "topik sangat langka", "limit": 3},
                )
            ],
            candidates=[SimpleNamespace(content=SimpleNamespace(parts=[]))],
        )
        final_payload = {
            "mode_aksi": "insert",
            "penjelasan_chat": "Jurnal belum ditemukan, namun kerangka bab tetap disusun.",
            "blok_dokumen_word": [
                {
                    "tipe": "sub_bab",
                    "teks": "A. Latar Belakang",
                    "judul_tabel": "",
                    "header": [],
                    "baris": [],
                },
                {
                    "tipe": "paragraf",
                    "teks": "Sistem Informasi Griya Putri Tattakang dikembangkan untuk pengelolaan layanan warga.",
                    "judul_tabel": "",
                    "header": [],
                    "baris": [],
                },
            ],
        }
        final_response = SimpleNamespace(
            function_calls=[],
            candidates=[
                SimpleNamespace(
                    content=SimpleNamespace(
                        parts=[SimpleNamespace(text=json.dumps(final_payload))]
                    )
                )
            ],
            text=json.dumps(final_payload),
        )
        with (
            patch("main.load_grounding", return_value=self.grounding),
            patch("main.guideline_quotes", return_value=[]),
            patch(
                "main._generate_content_with_fallback",
                side_effect=[(tool_call_response, None), (final_response, None)],
            ),
            patch(
                "main.search_academic",
                return_value={"query": "topik sangat langka", "results": [], "provider_errors": []},
            ),
            patch.dict(os.environ, {"GEMINI_API_KEY": "test-key"}),
        ):
            response = main.chat(main.ChatRequest(pesan="Buatkan kajian pustaka topik langka"))

        self.assertEqual(response.mode_aksi, "insert")
        self.assertEqual(len(response.blok_dokumen_word), 2)
        self.assertTrue(any("belum menemukan artikel" in item for item in response.peringatan))

    def test_fabricated_doi_triggers_correction_and_blocks_if_uncorrected(self) -> None:
        bad_payload = {
            "mode_aksi": "insert",
            "penjelasan_chat": "Kutipan DOI palsu 10.9999/fake.doi.1",
            "blok_dokumen_word": [],
        }
        bad_response = SimpleNamespace(
            function_calls=[],
            candidates=[
                SimpleNamespace(
                    content=SimpleNamespace(
                        parts=[SimpleNamespace(text=json.dumps(bad_payload))]
                    )
                )
            ],
            text=json.dumps(bad_payload),
        )
        with (
            patch("main.load_grounding", return_value=self.grounding),
            patch("main.guideline_quotes", return_value=[]),
            patch(
                "main._generate_content_with_fallback",
                side_effect=[(bad_response, None), (bad_response, None)],
            ),
            patch.dict(os.environ, {"GEMINI_API_KEY": "test-key"}),
        ):
            with self.assertRaises(HTTPException) as ctx:
                main.chat(main.ChatRequest(pesan="Buatkan ringkasan teori"))

        self.assertEqual(ctx.exception.status_code, 502)

    def test_table_block_requires_consistent_columns(self) -> None:
        with self.assertRaises(ValueError):
            main.DocumentBlock(
                tipe="tabel",
                judul_tabel="Tabel 1. Uji",
                header=["Aspek", "Hasil"],
                baris=[["Keamanan"]],
            )

    def test_verified_source_builds_citation_only_from_api_metadata(self) -> None:
        source = main._verified_source(
            {
                "title": "Housing information systems",
                "authors": ["Jane Doe", "John Smith"],
                "year": 2024,
                "journal": "Journal of Housing",
                "doi": "10.1234/example",
            }
        )

        self.assertEqual(
            source.sitasi_apa,
            (
                "Doe, J. & Smith, J. (2024). Housing information systems. "
                "Journal of Housing. https://doi.org/10.1234/example"
            ),
        )

    def test_audit_reports_detected_dois_and_unm_guidance(self) -> None:
        llm_result = {
            "ringkasan": "Periksa kembali keterkaitan tujuan dan metode.",
            "koherensi": [],
            "temuan_sitasi": [],
            "saran_parafrase_berintegritas": [],
        }
        with (
            patch("main.load_grounding", return_value=self.grounding),
            patch("main._generate_structured_json", return_value=(llm_result, None)),
        ):
            response = main.audit_document(
                main.DocumentAuditRequest(
                    teks_dokumen="Rancangan penelitian. DOI: 10.1234/Example.1."
                )
            )

        self.assertEqual(response.doi_terdeteksi, ["10.1234/Example.1"])
        self.assertTrue(any("20%" in item for item in response.peringatan))

    def test_grounding_loader_extracts_unm_2025_without_old_blocking_warnings(self) -> None:
        grounding = grounding_loader.load_grounding()
        self.assertEqual(grounding.warnings, [])
        joined = "\n".join(grounding.guideline_sections.values())
        self.assertNotIn("tidak tersedia sebagai teks PDF", joined)
        self.assertNotIn("Draf ditahan", joined)
        self.assertTrue(
            any("Sampul" in key for key in grounding.guideline_sections)
        )
        self.assertTrue(
            any("20%" in key for key in grounding.guideline_sections)
        )

    def test_default_model_is_valid_fallback(self) -> None:
        for configured in ("", "gemini-2.5-flash"):
            with self.subTest(configured=configured), patch.dict(
                os.environ, {"GEMINI_MODEL": configured}
            ):
                self.assertEqual(main.health()["model"], "gemini-3.5-flash-lite")

    def test_document_context_is_forwarded_to_llm(self) -> None:
        draft = main.ChatResponse(
            penjelasan_chat="Sub-bab lanjutan telah disusun selaras dengan BAB I.",
            daftar_sumber_terverifikasi=[],
            blok_dokumen_word=[
                main.DocumentBlock(tipe="sub_bab", teks="C. Tujuan Penelitian")
            ],
            mode_aksi="insert",
        )
        doc_summary = "Kerangka Heading Dokumen:\n- BAB I PENDAHULUAN\n- A. Latar Belakang"
        with (
            patch("main.load_grounding", return_value=self.grounding),
            patch("main.guideline_quotes", return_value=[]),
            patch("main._call_llm", return_value=(draft, [])) as call_llm,
            patch.dict(os.environ, {"GEMINI_API_KEY": "test-key"}),
        ):
            response = main.chat(
                main.ChatRequest(
                    pesan="Lanjutkan ke Tujuan Penelitian",
                    konteks_dokumen=doc_summary,
                )
            )

        self.assertEqual(response.mode_aksi, "insert")
        self.assertEqual(call_llm.call_args.kwargs["document_context"], doc_summary)

    def test_unverified_parenthetical_citation_is_corrected_and_stripped(self) -> None:
        verified_paper = {
            "title": "Subsidized Housing Portals",
            "authors": ["Jane Doe"],
            "year": 2024,
            "journal": "Journal of Systems",
            "doi": "10.1234/housing.2024",
            "abstract": "Digital housing portal analysis.",
            "provider": "OpenAlex",
        }
        tool_call_response = SimpleNamespace(
            function_calls=[
                SimpleNamespace(
                    name="search_academic_journals",
                    args={"query": "perumahan subsidi", "limit": 3},
                )
            ],
            candidates=[SimpleNamespace(content=SimpleNamespace(parts=[]))],
        )
        unverified_payload = {
            "mode_aksi": "insert",
            "penjelasan_chat": "Sintesis literatur disusun berdasarkan (Doe, 2024) dan (Fiktif, 2021).",
            "blok_dokumen_word": [
                {
                    "tipe": "paragraf",
                    "teks": (
                        "Digitalisasi layanan perumahan meningkatkan transparansi (Doe, 2024), "
                        "sebagaimana diklaim pada studi terdahulu (Fiktif, 2021)."
                    ),
                    "judul_tabel": "",
                    "header": [],
                    "baris": [],
                }
            ],
        }
        unverified_response = SimpleNamespace(
            function_calls=[],
            candidates=[
                SimpleNamespace(
                    content=SimpleNamespace(
                        parts=[SimpleNamespace(text=json.dumps(unverified_payload))]
                    )
                )
            ],
            text=json.dumps(unverified_payload),
        )
        with (
            patch("main.load_grounding", return_value=self.grounding),
            patch("main.guideline_quotes", return_value=[]),
            patch(
                "main._generate_content_with_fallback",
                side_effect=[
                    (tool_call_response, None),
                    (unverified_response, None),
                    (unverified_response, None),
                ],
            ),
            patch(
                "main.search_academic",
                return_value={
                    "query": "perumahan subsidi",
                    "results": [verified_paper],
                    "provider_errors": [],
                },
            ),
            patch.dict(os.environ, {"GEMINI_API_KEY": "test-key"}),
        ):
            response = main.chat(
                main.ChatRequest(pesan="Susun kajian pustaka perumahan subsidi")
            )

        rendered_text = response.penjelasan_chat + " " + response.blok_dokumen_word[0].teks
        self.assertIn("(Doe, 2024)", rendered_text)
        self.assertNotIn("(Fiktif, 2021)", rendered_text)
        self.assertEqual(response.daftar_sumber_terverifikasi[0].doi, "10.1234/housing.2024")
        self.assertTrue(any("Sitasi tanpa pasangan DOI" in w for w in response.peringatan))

    def test_chat_stream_emits_steps_and_final_result(self) -> None:
        async def _collect_stream() -> list[dict[str, object]]:
            streaming_response = main.chat_stream(
                main.ChatRequest(pesan="Rapikan Format UNM")
            )
            items: list[dict[str, object]] = []
            async for chunk in streaming_response.body_iterator:
                text = chunk.decode("utf-8") if isinstance(chunk, bytes) else str(chunk)
                for line in text.splitlines():
                    if line.strip():
                        items.append(json.loads(line))
            return items

        lines = asyncio.run(_collect_stream())
        step_ids = [item["step"] for item in lines if item.get("type") == "step"]
        self.assertIn("read_context", step_ids)
        self.assertIn("search_journals", step_ids)
        self.assertIn("generate_verify", step_ids)
        results = [item for item in lines if item.get("type") == "result"]
        self.assertEqual(len(results), 1)
        self.assertEqual(results[0]["data"]["mode_aksi"], "format_document")

    def test_bilingual_academic_search_runs_parallel_and_balances_results(self) -> None:
        captured_calls: list[tuple[str, dict[str, object]]] = []

        def fake_get(url: str, params=None, headers=None, timeout=None):
            captured_calls.append((url, dict(params or {})))
            if "openalex.org" in url:
                payload = {
                    "results": [
                        {
                            "doi": "https://doi.org/10.1000/intl.1",
                            "title": "Subsidized Housing Finance",
                            "authorships": [{"author": {"display_name": "Alice Brown"}}],
                            "publication_year": 2024,
                            "primary_location": {"source": {"display_name": "Housing Studies"}},
                            "abstract_inverted_index": {"Housing": [0], "study": [1]},
                        },
                        {
                            "doi": "https://doi.org/10.1000/shared.1",
                            "title": "Shared Paper",
                            "authorships": [{"author": {"display_name": "Budi Santoso"}}],
                            "publication_year": 2023,
                            "primary_location": {"source": {"display_name": "Jurnal Nasional"}},
                            "abstract_inverted_index": None,
                        },
                    ]
                }
            else:
                payload = {
                    "message": {
                        "items": [
                            {
                                "DOI": "10.2000/indo.1",
                                "title": ["Sistem Informasi Pengaduan Warga Perumahan"],
                                "author": [{"given": "Andi", "family": "Wijaya"}],
                                "published-print": {"date-parts": [[2024]]},
                                "container-title": ["Jurnal Sistem Informasi Indonesia"],
                                "abstract": "<p>Aplikasi pengaduan warga berbasis web.</p>",
                            },
                            {
                                "DOI": "10.1000/shared.1",
                                "title": ["Shared Paper"],
                                "author": [{"given": "Budi", "family": "Santoso"}],
                                "published-print": {"date-parts": [[2023]]},
                                "container-title": ["Jurnal Nasional"],
                                "abstract": "Abstrak dari Crossref.",
                            },
                        ]
                    }
                }
            return SimpleNamespace(raise_for_status=lambda: None, json=lambda: payload)

        with patch("academic_search.requests.get", side_effect=fake_get):
            result = academic_search.search_academic(
                "sistem informasi layanan pengaduan warga perumahan subsidi KPR FLPP",
                limit=4,
            )

        self.assertEqual(len(captured_calls), 2)
        self.assertIn("subsidized housing", result["queries_used"]["international"].lower())
        self.assertIn("perumahan subsidi", result["queries_used"]["indonesian"].lower())
        dois = [item["doi"] for item in result["results"]]
        self.assertEqual(len(dois), 3)
        self.assertIn("10.1000/intl.1", dois)
        self.assertIn("10.2000/indo.1", dois)
        shared = next(item for item in result["results"] if item["doi"] == "10.1000/shared.1")
        self.assertEqual(shared["abstract"], "Abstrak dari Crossref.")


class DualMode9RouterTests(unittest.TestCase):
    def setUp(self) -> None:
        main._last_9router_failure = None
        self.grounding = SimpleNamespace(
            facts="Nama sistem: SIGPT.",
            guideline="",
            guideline_sections={},
            warnings=[],
        )

    def tearDown(self) -> None:
        main._last_9router_failure = None

    def test_health_reports_9router_when_reachable_without_failure(self) -> None:
        with (
            patch.dict(
                os.environ,
                {
                    "USE_9ROUTER": "true",
                    "ROUTER_BASE_URL": "http://localhost:20128/v1",
                    "ROUTER_API_KEY": "sk-test",
                    "ROUTER_MODEL": "auto",
                    "GEMINI_API_KEY": "gemini-test",
                },
            ),
            patch("main._probe_9router_models", return_value=(True, None)),
        ):
            status = main.health()

        self.assertEqual(status["status"], "ok")
        self.assertEqual(status["provider"], "9Router Proxy")
        self.assertEqual(status["active_route"], "9router")
        self.assertEqual(status["label_jalur_ai"], "9Router Proxy")
        self.assertEqual(status["model"], "auto")

    def test_health_falls_back_to_direct_gemini_when_9router_unreachable_or_failed(self) -> None:
        with (
            patch.dict(
                os.environ,
                {
                    "USE_9ROUTER": "true",
                    "ROUTER_BASE_URL": "http://localhost:20128/v1",
                    "ROUTER_API_KEY": "sk-9router",
                    "ROUTER_MODEL": "auto",
                    "GEMINI_API_KEY": "gemini-test",
                    "GEMINI_MODEL": "gemini-3.5-flash-lite",
                },
            ),
            patch("main._probe_9router_models", return_value=(False, "connection refused")),
        ):
            status = main.health()

        self.assertEqual(status["provider"], "Google Gemini")
        self.assertEqual(status["active_route"], "gemini")
        self.assertEqual(status["label_jalur_ai"], "Direct Gemini")
        self.assertIn("connection refused", status["fallback_reason"])

        with (
            patch.dict(
                os.environ,
                {
                    "USE_9ROUTER": "true",
                    "ROUTER_BASE_URL": "http://localhost:20128/v1",
                    "ROUTER_API_KEY": "sk-9router",
                    "ROUTER_MODEL": "auto",
                    "GEMINI_API_KEY": "gemini-test",
                },
            ),
            patch("main._probe_9router_models", return_value=(True, None)),
        ):
            main._record_9router_failure("401 Invalid API key")
            degraded = main.health()

        self.assertEqual(degraded["active_route"], "gemini")
        self.assertEqual(degraded["label_jalur_ai"], "Direct Gemini")
        self.assertIn("401", degraded["fallback_reason"])

    def test_chat_uses_9router_primary_with_tool_calling(self) -> None:
        paper = {
            "title": "Housing Portal Design",
            "authors": ["Jane Doe"],
            "year": 2024,
            "journal": "Journal of Systems",
            "doi": "10.1234/housing.2024",
            "abstract": "Digital housing portal analysis.",
            "provider": "OpenAlex",
        }
        tool_call = SimpleNamespace(
            id="call_1",
            function=SimpleNamespace(
                name="search_academic_journals",
                arguments=json.dumps({"query": "housing portal", "limit": 2}),
            ),
        )
        first_completion = SimpleNamespace(
            model="skripsi-combo",
            choices=[
                SimpleNamespace(
                    message=SimpleNamespace(content="", tool_calls=[tool_call])
                )
            ],
        )
        final_payload = {
            "mode_aksi": "insert",
            "penjelasan_chat": "Kajian pustaka disusun melalui 9Router dengan DOI terverifikasi.",
            "blok_dokumen_word": [
                {
                    "tipe": "paragraf",
                    "teks": "Layanan digital meningkatkan transparansi (Doe, 2024).",
                    "judul_tabel": "",
                    "header": [],
                    "baris": [],
                }
            ],
        }
        second_completion = SimpleNamespace(
            model="skripsi-combo",
            choices=[
                SimpleNamespace(
                    message=SimpleNamespace(
                        content=json.dumps(final_payload), tool_calls=[]
                    )
                )
            ],
        )

        class FakeOpenAIClient:
            def __init__(self, **kwargs):
                self.kwargs = kwargs
                self.chat = SimpleNamespace(
                    completions=SimpleNamespace(
                        create=self._create,
                    )
                )
                self._calls = 0

            def _create(self, **kwargs):
                self._calls += 1
                return first_completion if self._calls == 1 else second_completion

        with (
            patch.dict(
                os.environ,
                {
                    "USE_9ROUTER": "true",
                    "ROUTER_BASE_URL": "http://localhost:20128/v1",
                    "ROUTER_API_KEY": "sk-real-key",
                    "ROUTER_MODEL": "auto",
                    "GEMINI_API_KEY": "",
                },
            ),
            patch("main.load_grounding", return_value=self.grounding),
            patch("main.guideline_quotes", return_value=[]),
            patch("main.OpenAI", FakeOpenAIClient),
            patch(
                "main.search_academic",
                return_value={
                    "query": "housing portal",
                    "results": [paper],
                    "provider_errors": [],
                },
            ) as search_mock,
        ):
            response = main.chat(
                main.ChatRequest(pesan="Buatkan kajian pustaka portal perumahan")
            )

        search_mock.assert_called_once_with("housing portal", limit=2)
        self.assertEqual(response.jalur_ai, "9router")
        self.assertEqual(response.label_jalur_ai, "9Router Proxy")
        self.assertEqual(response.model_aktif, "skripsi-combo")
        self.assertEqual(response.mode_aksi, "insert")
        self.assertEqual(response.daftar_sumber_terverifikasi[0].doi, "10.1234/housing.2024")

    def test_chat_transparently_falls_back_to_direct_gemini_when_9router_fails(self) -> None:
        gemini_payload = {
            "mode_aksi": "insert",
            "penjelasan_chat": "Draf disusun melalui fallback Direct Gemini.",
            "blok_dokumen_word": [
                {
                    "tipe": "paragraf",
                    "teks": "Sistem Informasi SIGPT berjalan di atas Laravel dan SQLite.",
                    "judul_tabel": "",
                    "header": [],
                    "baris": [],
                }
            ],
        }
        gemini_response = SimpleNamespace(
            function_calls=[],
            candidates=[
                SimpleNamespace(
                    content=SimpleNamespace(
                        parts=[SimpleNamespace(text=json.dumps(gemini_payload))]
                    )
                )
            ],
            text=json.dumps(gemini_payload),
        )

        class FailingOpenAIClient:
            def __init__(self, **kwargs):
                self.chat = SimpleNamespace(
                    completions=SimpleNamespace(
                        create=lambda **_: (_ for _ in ()).throw(
                            main.OpenAIError("401 Invalid API key")
                        )
                    )
                )

        with (
            patch.dict(
                os.environ,
                {
                    "USE_9ROUTER": "true",
                    "ROUTER_BASE_URL": "http://localhost:20128/v1",
                    "ROUTER_API_KEY": "sk-9router",
                    "ROUTER_MODEL": "auto",
                    "GEMINI_API_KEY": "gemini-test",
                },
            ),
            patch("main.load_grounding", return_value=self.grounding),
            patch("main.guideline_quotes", return_value=[]),
            patch("main.OpenAI", FailingOpenAIClient),
            patch(
                "main._generate_content_with_fallback",
                return_value=(gemini_response, None),
            ),
            patch("main._probe_9router_models", return_value=(True, None)),
        ):
            response = main.chat(main.ChatRequest(pesan="Jelaskan arsitektur SIGPT"))
            health_after = main.health()

        self.assertEqual(response.jalur_ai, "gemini")
        self.assertEqual(response.label_jalur_ai, "Direct Gemini")
        self.assertEqual(response.mode_aksi, "insert")
        self.assertTrue(any("9Router Proxy" in w for w in response.peringatan))
        self.assertEqual(health_after["active_route"], "gemini")
        self.assertEqual(health_after["label_jalur_ai"], "Direct Gemini")

    def test_audit_uses_9router_and_falls_back_to_gemini(self) -> None:
        audit_payload = {
            "ringkasan": "Koherensi BAB I–III baik.",
            "koherensi": [],
            "temuan_sitasi": [],
            "saran_parafrase_berintegritas": [],
        }

        class SuccessOpenAIClient:
            def __init__(self, **kwargs):
                self.chat = SimpleNamespace(
                    completions=SimpleNamespace(
                        create=lambda **_: SimpleNamespace(
                            model="skripsi-combo",
                            choices=[
                                SimpleNamespace(
                                    message=SimpleNamespace(
                                        content=json.dumps(audit_payload)
                                    )
                                )
                            ],
                        )
                    )
                )

        with (
            patch.dict(
                os.environ,
                {
                    "USE_9ROUTER": "true",
                    "ROUTER_BASE_URL": "http://localhost:20128/v1",
                    "ROUTER_API_KEY": "sk-real-key",
                    "ROUTER_MODEL": "auto",
                    "GEMINI_API_KEY": "gemini-test",
                },
            ),
            patch("main.load_grounding", return_value=self.grounding),
            patch("main.OpenAI", SuccessOpenAIClient),
        ):
            audit_9router = main.audit_document(
                main.DocumentAuditRequest(teks_dokumen="Naskah BAB I sampai III.")
            )

        self.assertEqual(audit_9router.jalur_ai, "9router")
        self.assertEqual(audit_9router.label_jalur_ai, "9Router Proxy")

        class FailingOpenAIClient:
            def __init__(self, **kwargs):
                self.chat = SimpleNamespace(
                    completions=SimpleNamespace(
                        create=lambda **_: (_ for _ in ()).throw(
                            main.OpenAIError("9Router offline")
                        )
                    )
                )

        with (
            patch.dict(
                os.environ,
                {
                    "USE_9ROUTER": "true",
                    "ROUTER_BASE_URL": "http://localhost:20128/v1",
                    "ROUTER_API_KEY": "sk-9router",
                    "ROUTER_MODEL": "auto",
                    "GEMINI_API_KEY": "gemini-test",
                },
            ),
            patch("main.load_grounding", return_value=self.grounding),
            patch("main.OpenAI", FailingOpenAIClient),
            patch(
                "main._generate_content_with_fallback",
                return_value=(
                    SimpleNamespace(text=json.dumps(audit_payload)),
                    None,
                ),
            ),
        ):
            audit_gemini = main.audit_document(
                main.DocumentAuditRequest(teks_dokumen="Naskah BAB I sampai III.")
            )

        self.assertEqual(audit_gemini.jalur_ai, "gemini")
        self.assertEqual(audit_gemini.label_jalur_ai, "Direct Gemini")
        self.assertTrue(any("9Router Proxy" in w for w in audit_gemini.peringatan))


class CitationFilterAndNumberingTests(unittest.TestCase):
    def setUp(self) -> None:
        env_patcher = patch.dict(os.environ, {"USE_9ROUTER": "false"})
        env_patcher.start()
        self.addCleanup(env_patcher.stop)
        main._last_9router_failure = None
        self.grounding = SimpleNamespace(
            facts="Nama sistem: SIGPT.",
            guideline="",
            guideline_sections={},
            warnings=[],
        )

    def test_normalize_numbered_point_adds_space_after_dot_without_breaking_decimals(self) -> None:
        self.assertEqual(
            main._normalize_numbered_point("1.Bagaimana sistem SIGPT bekerja?"),
            "1. Bagaimana sistem SIGPT bekerja?",
        )
        self.assertEqual(
            main._normalize_numbered_point("1.2.Tujuan penelitian ini"),
            "1.2. Tujuan penelitian ini",
        )
        self.assertEqual(
            main._normalize_numbered_point("1)Merancang antarmuka web"),
            "1) Merancang antarmuka web",
        )
        self.assertEqual(
            main._normalize_numbered_point("1.5 juta unit rumah bersubsidi"),
            "1.5 juta unit rumah bersubsidi",
        )

    def test_strip_bibliography_and_citation_matching_ignores_unquoted_bibliography_entries(self) -> None:
        doc_with_bib = (
            "A. Latar Belakang\n"
            "Digitalisasi KPR FLPP meningkatkan transparansi (Doe, 2024).\n"
            "Studi lain menegaskan hal serupa oleh Müller dkk. (2023).\n"
            "DAFTAR PUSTAKA\n"
            "Uncited, X. (2022). Unused paper. Journal. https://doi.org/10.9999/unused.2022\n"
        )
        body_only = main._strip_bibliography_section(doc_with_bib)
        self.assertNotIn("Uncited, X.", body_only)
        self.assertIn("(Doe, 2024)", body_only)

        cited_paper = {"authors": ["Jane Doe"], "year": 2024, "doi": "10.1234/doe.2024"}
        accented_paper = {"authors": ["Hans Müller"], "year": 2023, "doi": "10.1234/muller.2023"}
        uncited_paper = {"authors": ["Xavier Uncited"], "year": 2022, "doi": "10.9999/unused.2022"}

        self.assertTrue(main._paper_is_cited_in_text(cited_paper, body_only))
        self.assertTrue(main._paper_is_cited_in_text(accented_paper, body_only))
        self.assertFalse(main._paper_is_cited_in_text(uncited_paper, body_only))

    def test_chat_filters_daftar_sumber_and_bibliography_blocks_to_cited_papers_only(self) -> None:
        cited_paper = {
            "title": "Digital Housing Portals",
            "authors": ["Jane Doe"],
            "year": 2024,
            "journal": "Journal of Systems",
            "doi": "10.1234/housing.2024",
            "abstract": "Digital housing portal analysis.",
            "provider": "OpenAlex",
        }
        uncited_paper = {
            "title": "Unused Housing Finance Study",
            "authors": ["Budi Santoso"],
            "year": 2023,
            "journal": "Jurnal Properti",
            "doi": "10.5678/unused.2023",
            "abstract": "Not cited in draft.",
            "provider": "Crossref",
        }
        draft = main.ChatResponse(
            penjelasan_chat="Bab I disusun dengan sitasi terverifikasi.",
            daftar_sumber_terverifikasi=[],
            blok_dokumen_word=[
                main.DocumentBlock(tipe="sub_bab", teks="B. Rumusan Masalah"),
                main.DocumentBlock(
                    tipe="poin_bernomor",
                    teks="1.Bagaimana arsitektur sistem SIGPT (Doe, 2024)?",
                ),
                main.DocumentBlock(tipe="judul_bab", teks="DAFTAR PUSTAKA"),
                main.DocumentBlock(
                    tipe="daftar_pustaka",
                    teks="Santoso, B. (2023). Unused Housing Finance Study. https://doi.org/10.5678/unused.2023",
                ),
            ],
            mode_aksi="insert",
        )
        with (
            patch("main.load_grounding", return_value=self.grounding),
            patch("main.guideline_quotes", return_value=[]),
            patch("main._call_llm", return_value=(draft, [cited_paper, uncited_paper])),
            patch.dict(os.environ, {"GEMINI_API_KEY": "test-key"}),
        ):
            response = main.chat(
                main.ChatRequest(pesan="Susun Rumusan Masalah BAB I")
            )

        self.assertEqual(
            response.blok_dokumen_word[1].teks,
            "1. Bagaimana arsitektur sistem SIGPT (Doe, 2024)?",
        )
        artikel_sources = [
            s for s in response.daftar_sumber_terverifikasi if s.jenis == "artikel"
        ]
        self.assertEqual(len(artikel_sources), 1)
        self.assertEqual(artikel_sources[0].doi, "10.1234/housing.2024")
        self.assertFalse(
            any(b.tipe == "daftar_pustaka" for b in response.blok_dokumen_word)
        )

    def test_chat_removes_empty_daftar_pustaka_heading_when_no_cited_papers(self) -> None:
        uncited_paper = {
            "title": "Unused Housing Finance Study",
            "authors": ["Budi Santoso"],
            "year": 2023,
            "journal": "Jurnal Properti",
            "doi": "10.5678/unused.2023",
            "abstract": "Not cited in draft.",
            "provider": "Crossref",
        }
        draft = main.ChatResponse(
            penjelasan_chat="Rumusan masalah disusun tanpa sitasi eksternal.",
            daftar_sumber_terverifikasi=[],
            blok_dokumen_word=[
                main.DocumentBlock(tipe="sub_bab", teks="B. Rumusan Masalah"),
                main.DocumentBlock(
                    tipe="poin_bernomor",
                    teks="1.Bagaimana arsitektur sistem SIGPT?",
                ),
                main.DocumentBlock(tipe="judul_bab", teks="DAFTAR PUSTAKA"),
                main.DocumentBlock(
                    tipe="daftar_pustaka",
                    teks="Santoso, B. (2023). Unused Housing Finance Study. https://doi.org/10.5678/unused.2023",
                ),
            ],
            mode_aksi="insert",
        )
        with (
            patch("main.load_grounding", return_value=self.grounding),
            patch("main.guideline_quotes", return_value=[]),
            patch("main._call_llm", return_value=(draft, [uncited_paper])),
            patch.dict(os.environ, {"GEMINI_API_KEY": "test-key"}),
        ):
            response = main.chat(
                main.ChatRequest(pesan="Susun Rumusan Masalah BAB I")
            )

        artikel_sources = [
            s for s in response.daftar_sumber_terverifikasi if s.jenis == "artikel"
        ]
        self.assertEqual(artikel_sources, [])
        self.assertFalse(
            any(b.tipe == "daftar_pustaka" for b in response.blok_dokumen_word)
        )
        self.assertFalse(
            any("DAFTAR PUSTAKA" in b.teks.upper() for b in response.blok_dokumen_word)
        )


if __name__ == "__main__":
    unittest.main()
