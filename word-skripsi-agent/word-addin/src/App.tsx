import { useEffect, useMemo, useRef, useState } from "react";
import {
  bacaKonteksDokumenAktif,
  formatSeluruhDokumenUNM,
  insertBlocksIntoWord,
  readDocumentText,
  readSelectionText,
  sinkronkanDaftarPustaka,
  undoLastTyping,
  type ActiveDocumentContext,
  type BibliographyReference,
  type WordBlock,
} from "./wordService";

type AgentStepId =
  | "read_context"
  | "search_journals"
  | "generate_verify"
  | "write_word";

type AgentStepStatus = "pending" | "in_progress" | "done" | "skipped" | "error";

interface AgentStep {
  id: AgentStepId;
  label: string;
  status: AgentStepStatus;
  detail?: string;
}

interface Source {
  jenis: "artikel" | "pedoman" | "fakta_proyek";
  judul: string;
  doi?: string | null;
  authors?: string[];
  year?: number | null;
  journal?: string | null;
  sitasi_apa?: string | null;
  kutipan_pedoman?: string | null;
  kutipan_fakta?: string | null;
  url?: string | null;
}

type AiRouteId = "9router" | "gemini";

interface HealthResponse {
  status: string;
  provider: string;
  model: string;
  active_route?: AiRouteId;
  label_jalur_ai?: string;
  router_configured?: boolean;
  router_reachable?: boolean;
  fallback_reason?: string | null;
}

interface RouteBadgeState {
  route: AiRouteId | null;
  label: string;
  model?: string;
  detail?: string;
  offline?: boolean;
}

interface ChatResponse {
  penjelasan_chat: string;
  daftar_sumber_terverifikasi: Source[];
  blok_dokumen_word: WordBlock[];
  peringatan: string[];
  mode_aksi: "insert" | "replace_selection" | "format_document" | "none";
  jalur_ai?: AiRouteId | null;
  label_jalur_ai?: string | null;
  model_aktif?: string | null;
}

interface ChatMessage {
  role: "user" | "assistant";
  content: string;
}

interface UploadItem { file: File; preview?: string; }

async function resizeImageForUpload(file: File): Promise<File> {
  if (!file.type.startsWith("image/")) return file;
  const bitmap = await createImageBitmap(file);
  const scale = Math.min(1, 800 / bitmap.width);
  const canvas = document.createElement("canvas");
  canvas.width = Math.max(1, Math.round(bitmap.width * scale));
  canvas.height = Math.max(1, Math.round(bitmap.height * scale));
  const context = canvas.getContext("2d");
  if (!context) return file;
  context.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
  const blob = await new Promise<Blob | null>((resolve) =>
    canvas.toBlob(resolve, "image/jpeg", 0.8),
  );
  bitmap.close();
  return blob ? new File([blob], `${file.name.replace(/\.[^.]+$/, "")}.jpg`, { type: "image/jpeg" }) : file;
}

interface ConversationTurn {
  id: string;
  role: "user" | "assistant";
  text: string;
  selectionCharCount?: number;
  documentHeadingCount?: number;
  response?: ChatResponse;
  steps?: AgentStep[];
  actionStatus?: string;
}

interface SearchRecord {
  title: string;
  authors: string[];
  year: number | null;
  journal: string | null;
  doi: string;
  abstract: string;
  provider: string;
}

interface SearchResponse {
  results: SearchRecord[];
  provider_errors: string[];
}

interface AuditFinding {
  aspek: string;
  temuan: string;
  saran: string;
}

interface ParaphraseSuggestion {
  teks_asli: string;
  saran_parafrase: string;
  catatan_atribusi: string;
}

interface AuditResponse {
  ringkasan: string;
  koherensi: AuditFinding[];
  temuan_sitasi: AuditFinding[];
  doi_terdeteksi: string[];
  saran_parafrase_berintegritas: ParaphraseSuggestion[];
  peringatan: string[];
  jalur_ai?: AiRouteId | null;
  label_jalur_ai?: string | null;
  model_aktif?: string | null;
}

function createInitialAgentSteps(): AgentStep[] {
  return [
    {
      id: "read_context",
      label: "Membaca struktur dokumen Word & Pedoman UNM 2025",
      status: "pending",
    },
    {
      id: "search_journals",
      label: "Mencari & memverifikasi jurnal ilmiah (DOI)",
      status: "pending",
    },
    {
      id: "generate_verify",
      label: "Menyusun naskah & memvalidasi sitasi",
      status: "pending",
    },
    {
      id: "write_word",
      label: "Mengetikkan ke Microsoft Word & menyinkronkan Daftar Pustaka",
      status: "pending",
    },
  ];
}

function stepMarker(status: AgentStepStatus): string {
  switch (status) {
    case "done":
      return "[✓]";
    case "in_progress":
      return "[…]";
    case "skipped":
      return "[–]";
    case "error":
      return "[!]";
    default:
      return "[ ]";
  }
}

async function postJson<T>(path: string, body: unknown): Promise<T> {
  const controller = new AbortController();
  const timeout = window.setTimeout(() => controller.abort(), 120_000);
  try {
    const response = await fetch(`/api${path}`, {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify(body),
      signal: controller.signal,
    });
  if (!response.ok) {
    const payload = (await response.json().catch(() => null)) as
      | { detail?: string }
      | null;
    throw new Error(payload?.detail ?? `Permintaan gagal (${response.status}).`);
  }
    return (await response.json()) as T;
  } finally {
    window.clearTimeout(timeout);
  }
}

type StreamStepEvent = {
  type: "step";
  step: AgentStepId;
  status: AgentStepStatus;
  detail?: string | null;
};

type StreamResultEvent = {
  type: "result";
  data: ChatResponse;
};

type StreamErrorEvent = {
  type: "error";
  detail?: string;
};

async function postChatStream(
  body: unknown,
  onStep: (step: AgentStepId, status: AgentStepStatus, detail?: string) => void,
): Promise<ChatResponse> {
  const controller = new AbortController();
  const timeout = window.setTimeout(() => controller.abort(), 120_000);
  const response = await fetch("/api/chat-stream", {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify(body),
    signal: controller.signal,
  });

  if (response.status === 404 || response.status === 405) {
    window.clearTimeout(timeout);
    return postJson<ChatResponse>("/chat", body);
  }
  if (!response.ok) {
    const payload = (await response.json().catch(() => null)) as
      | { detail?: string }
      | null;
    throw new Error(payload?.detail ?? `Permintaan gagal (${response.status}).`);
  }
  if (!response.body) {
    return postJson<ChatResponse>("/chat", body);
  }

  const reader = response.body.getReader();
  const decoder = new TextDecoder("utf-8");
  let buffer = "";
  let finalResult: ChatResponse | null = null;

  const processLine = (rawLine: string) => {
    const line = rawLine.trim();
    if (!line) return;
    const event = JSON.parse(line) as
      | StreamStepEvent
      | StreamResultEvent
      | StreamErrorEvent;
    if (event.type === "step") {
      onStep(event.step, event.status, event.detail ?? undefined);
    } else if (event.type === "result") {
      finalResult = event.data;
    } else if (event.type === "error") {
      throw new Error(event.detail ?? "Agen gagal memproses permintaan.");
    }
  };

  while (true) {
    const { value, done } = await reader.read();
    if (done) break;
    buffer += decoder.decode(value, { stream: true });
    let newlineIndex = buffer.indexOf("\n");
    while (newlineIndex >= 0) {
      const line = buffer.slice(0, newlineIndex);
      buffer = buffer.slice(newlineIndex + 1);
      processLine(line);
      newlineIndex = buffer.indexOf("\n");
    }
  }
  if (buffer.trim()) {
    processLine(buffer);
  }
  window.clearTimeout(timeout);
  if (!finalResult) {
    throw new Error("Stream agen berakhir tanpa respons akhir.");
  }
  return finalResult;
}

function toBibliographyReference(source: Source): BibliographyReference | null {
  if (source.jenis !== "artikel" || !source.doi) return null;
  return {
    doi: source.doi,
    judul: source.judul,
    authors: source.authors,
    year: source.year,
    journal: source.journal,
    sitasi_apa: source.sitasi_apa,
  };
}

function toSearchReference(paper: SearchRecord): BibliographyReference {
  return {
    doi: paper.doi,
    judul: paper.title,
    authors: paper.authors,
    year: paper.year,
    journal: paper.journal,
  };
}

export default function App() {
  const [message, setMessage] = useState("");
  const [uploads, setUploads] = useState<UploadItem[]>([]);
  const [uploadContext, setUploadContext] = useState("");
  const [attachmentIds, setAttachmentIds] = useState<string[]>([]);
  const [messages, setMessages] = useState<ChatMessage[]>([]);
  const [turns, setTurns] = useState<ConversationTurn[]>([]);
  const [papers, setPapers] = useState<SearchRecord[]>([]);
  const [audit, setAudit] = useState<AuditResponse | null>(null);
  const [selectionText, setSelectionText] = useState("");
  const [ignoreSelection, setIgnoreSelection] = useState(false);
  const [busy, setBusy] = useState(false);
  const [canUndo, setCanUndo] = useState(false);
  const [activeSteps, setActiveSteps] = useState<AgentStep[] | null>(null);
  const [progress, setProgress] = useState("");
  const [error, setError] = useState("");
  const [notice, setNotice] = useState("");
  const [routeBadge, setRouteBadge] = useState<RouteBadgeState>({
    route: null,
    label: "Memeriksa jalur AI...",
  });
  const bottomRef = useRef<HTMLDivElement | null>(null);

  async function refreshHealthStatus() {
    try {
      const response = await fetch("/api/health");
      if (!response.ok) {
        throw new Error(`HTTP ${response.status}`);
      }
      const data = (await response.json()) as HealthResponse;
      const route =
        data.active_route ??
        (data.provider === "9Router Proxy" ? "9router" : "gemini");
      const label =
        data.label_jalur_ai ??
        (route === "9router" ? "9Router Proxy" : "Direct Gemini");
      setRouteBadge({
        route,
        label,
        model: data.model,
        detail: data.fallback_reason ?? undefined,
        offline: false,
      });
    } catch {
      setRouteBadge({
        route: null,
        label: "Backend Offline",
        offline: true,
      });
    }
  }

  function syncRouteFromResponse(payload: {
    jalur_ai?: AiRouteId | null;
    label_jalur_ai?: string | null;
    model_aktif?: string | null;
  }) {
    if (!payload.jalur_ai && !payload.label_jalur_ai) return;
    const route = payload.jalur_ai ?? (payload.label_jalur_ai === "9Router Proxy" ? "9router" : "gemini");
    const label =
      payload.label_jalur_ai ??
      (route === "9router" ? "9Router Proxy" : "Direct Gemini");
    setRouteBadge((prev) => ({
      route,
      label,
      model: payload.model_aktif ?? prev.model,
      offline: false,
    }));
  }

  useEffect(() => {
    void refreshHealthStatus();
  }, []);

  useEffect(() => {
    bottomRef.current?.scrollIntoView({ behavior: "smooth" });
  }, [turns, papers, audit, activeSteps, notice, progress, error]);

  useEffect(() => {
    if (typeof Office === "undefined") return;
    let active = true;
    let timer: number | undefined;
    let handlerRegistered = false;
    const eventType = Office.EventType.DocumentSelectionChanged;

    const refreshSelection = async () => {
      try {
        const selected = await readSelectionText();
        if (active) {
          setSelectionText(selected);
          setIgnoreSelection(false);
        }
      } catch (reason) {
        if (active) {
          setError(reason instanceof Error ? reason.message : String(reason));
        }
      }
    };

    const handleSelectionChanged = (
      _eventArgs?:
        | Office.BindingDataChangedEventArgs
        | Office.BindingSelectionChangedEventArgs,
    ) => {
      window.clearTimeout(timer);
      timer = window.setTimeout(() => void refreshSelection(), 120);
    };

    void Office.onReady()
      .then((info) => {
        if (!active || info.host !== Office.HostType.Word) return;
        Office.context.document.addHandlerAsync(
          eventType,
          handleSelectionChanged,
          (result) => {
            if (!active) return;
            if (result.status === Office.AsyncResultStatus.Failed) {
              handlerRegistered = false;
              setError(result.error.message);
              return;
            }
            void refreshSelection();
          },
        );
        handlerRegistered = true;
      })
      .catch((reason: unknown) => {
        if (active) {
          setError(reason instanceof Error ? reason.message : String(reason));
        }
      });

    return () => {
      active = false;
      window.clearTimeout(timer);
      if (handlerRegistered) {
        Office.context.document.removeHandlerAsync(eventType, {
          handler: handleSelectionChanged,
        });
      }
    };
  }, []);

  const allCollectedReferences = useMemo(() => {
    const map = new Map<string, BibliographyReference>();
    for (const turn of turns) {
      for (const source of turn.response?.daftar_sumber_terverifikasi ?? []) {
        const ref = toBibliographyReference(source);
        if (ref) map.set(ref.doi.toLowerCase(), ref);
      }
    }
    for (const paper of papers) {
      const ref = toSearchReference(paper);
      map.set(ref.doi.toLowerCase(), ref);
    }
    return [...map.values()];
  }, [turns, papers]);

  async function askAgent(explicitPrompt?: string) {
    const promptText = (explicitPrompt ?? message).trim();
    if (!promptText) return;

    let stepsSnapshot = createInitialAgentSteps().map((step) =>
      step.id === "read_context"
        ? {
            ...step,
            status: "in_progress" as const,
            detail: "Membaca struktur heading & teks sebelum kursor...",
          }
        : step,
    );
    const updateStep = (
      stepId: AgentStepId,
      status: AgentStepStatus,
      detail?: string,
    ) => {
      stepsSnapshot = stepsSnapshot.map((step) =>
        step.id === stepId
          ? {
              ...step,
              status,
              detail: detail !== undefined ? detail : step.detail,
            }
          : step,
      );
      setActiveSteps(stepsSnapshot);
    };

    if (!explicitPrompt) {
      setMessage("");
    }
    setBusy(true);
    setError("");
    setNotice("");
    setProgress("");
    setAudit(null);
    setActiveSteps(stepsSnapshot);

    let activeSelection = ignoreSelection ? "" : selectionText;
    let docContext: ActiveDocumentContext | null = null;
    if (typeof Office !== "undefined") {
      try {
        if (!ignoreSelection) {
          activeSelection = await readSelectionText();
          setSelectionText(activeSelection);
        }
      } catch {
        // Keep last observed selection if Word is busy
      }
      try {
        docContext = await bacaKonteksDokumenAktif();
        updateStep(
          "read_context",
          "done",
          `${docContext.headings.length} heading & ${docContext.recentTextBeforeCursor.length} karakter sebelum kursor`,
        );
      } catch {
        updateStep("read_context", "done", "Pedoman UNM 2025 & fakta penelitian siap");
      }
    } else {
      updateStep("read_context", "done", "Mode pratinjau browser (non-Word)");
    }

    const trimmedSelection = activeSelection.trim();
    if (uploads.length && !uploadContext) {
      setError("Tunggu hingga referensi unggahan selesai diproses.");
      setBusy(false);
      return;
    }
    const previousMessages = messages.slice(-20);
    const userTurnId = `user-${Date.now()}`;
    setTurns((prev) => [
      ...prev,
      {
        id: userTurnId,
        role: "user",
        text: promptText,
        selectionCharCount: trimmedSelection ? trimmedSelection.length : undefined,
        documentHeadingCount: docContext ? docContext.headings.length : undefined,
      },
    ]);

    try {
      const response = await postChatStream(
        {
          pesan: promptText,
          konteks_dokumen: docContext?.summary || undefined,
          selected_text: trimmedSelection || undefined,
          konteks_upload: uploadContext || undefined,
          lampiran_ids: attachmentIds,
          messages: previousMessages,
        },
        (stepId, status, detail) => {
          updateStep(stepId, status, detail);
        },
      );
      syncRouteFromResponse(response);

      const assistantContent =
        response.penjelasan_chat ||
        (response.blok_dokumen_word.length ? "Draf disusun untuk Word." : "");

      const nextMessages: ChatMessage[] = [
        ...previousMessages,
        { role: "user", content: promptText },
      ];
      if (assistantContent) {
        nextMessages.push({ role: "assistant", content: assistantContent });
      }
      setMessages(nextMessages.slice(-40));

      let actionStatus = "";
      if (response.mode_aksi === "format_document") {
        updateStep("write_word", "in_progress", "Menerapkan format Pedoman UNM 2025...");
        await formatSeluruhDokumenUNM();
        setCanUndo(false);
        actionStatus = "Format Pedoman UNM 2025 diterapkan ke seluruh dokumen.";
        setNotice(actionStatus);
        updateStep("write_word", "done", "Format seluruh dokumen selesai");
      } else if (response.mode_aksi === "replace_selection") {
        updateStep("write_word", "in_progress", "Memperbarui teks terpilih di Word...");
        await insertBlocksIntoWord(
          response.blok_dokumen_word,
          "replace_selection",
          (completed, total) => setProgress(`Memperbarui teks terpilih: ${completed}/${total}`),
          trimmedSelection,
        );
        setCanUndo(true);
        setSelectionText("");
        actionStatus = response.blok_dokumen_word.length
          ? "Teks terpilih diganti rapi di Word. Gunakan Undo jika perlu."
          : "Teks terpilih dihapus dari Word. Gunakan Undo jika perlu.";
        setNotice(actionStatus);
        updateStep("write_word", "done", "Teks terpilih diperbarui di Word");
      } else if (
        response.mode_aksi === "insert" &&
        response.blok_dokumen_word.length > 0
      ) {
        updateStep("write_word", "in_progress", "Mengetikkan naskah bertahap ke Word...");
        await insertBlocksIntoWord(
          response.blok_dokumen_word,
          "insert",
          (completed, total) => setProgress(`Mengetik ke Word: ${completed}/${total}`),
        );

        const newArticleRefs = response.daftar_sumber_terverifikasi
          .map(toBibliographyReference)
          .filter((item): item is BibliographyReference => item !== null);

        if (newArticleRefs.length > 0) {
          const mergedMap = new Map<string, BibliographyReference>();
          for (const existingRef of allCollectedReferences) {
            mergedMap.set(existingRef.doi.toLowerCase(), existingRef);
          }
          for (const newRef of newArticleRefs) {
            mergedMap.set(newRef.doi.toLowerCase(), newRef);
          }
          updateStep(
            "write_word",
            "in_progress",
            "Menyinkronkan Daftar Pustaka alfabetis (hanging indent 1,27 cm)...",
          );
          const addedCount = await sinkronkanDaftarPustaka([...mergedMap.values()], {
            throwIfEmpty: false,
          });
          setCanUndo(false);
          actionStatus = addedCount
            ? `Draf diketik ke Word & ${addedCount} referensi DOI yang dikutip disinkronkan ke Daftar Pustaka.`
            : "Draf diketik ke Word & Daftar Pustaka disinkronkan sesuai sitasi yang dikutip.";
          updateStep("write_word", "done", "Naskah diketik & Daftar Pustaka tersinkron");
        } else {
          setCanUndo(true);
          actionStatus = "Draf diketik bertahap ke Word. Gunakan Undo jika perlu.";
          updateStep(
            "write_word",
            "done",
            `${response.blok_dokumen_word.length} blok diketik ke Word`,
          );
        }
        setNotice(actionStatus);
      } else {
        updateStep("write_word", "skipped", "Respons percakapan (tanpa ketik ke Word)");
      }

      setTurns((prev) => [
        ...prev,
        {
          id: `assistant-${Date.now()}`,
          role: "assistant",
          text: assistantContent,
          response,
          steps: stepsSnapshot,
          actionStatus: actionStatus || undefined,
        },
      ]);
      setActiveSteps(null);
    } catch (reason) {
      const errorMessage = reason instanceof Error ? reason.message : String(reason);
      const failedStep =
        stepsSnapshot.find((step) => step.status === "in_progress")?.id ??
        "generate_verify";
      updateStep(failedStep, "error", errorMessage);
      setError(errorMessage);
    } finally {
      setBusy(false);
      setProgress("");
    }
  }

  async function searchJournals() {
    if (!message.trim()) {
      setError("Ketik topik atau kata kunci jurnal di kotak pesan terlebih dahulu.");
      return;
    }
    setBusy(true);
    setError("");
    setNotice("");
    setAudit(null);
    try {
      const result = await postJson<SearchResponse>("/search-journals", {
        query: message,
        limit: 5,
      });
      setPapers(result.results);
      if (!result.results.length) {
        setNotice("Tidak ditemukan artikel dengan DOI untuk kata kunci tersebut.");
      }
      if (result.provider_errors.length) setError(result.provider_errors.join(" "));
    } catch (reason) {
      setError(reason instanceof Error ? reason.message : String(reason));
    } finally {
      setBusy(false);
    }
  }

  async function verifyGuideline() {
    if (!message.trim()) {
      setError("Tempel klaim atau aturan yang ingin dicocokkan di kotak pesan.");
      return;
    }
    setBusy(true);
    setError("");
    setNotice("");
    try {
      const result = await postJson<{
        hasil: { klaim: string; status: string; bukti?: string | null }[];
        peringatan: string[];
      }>("/verify-facts", { klaim: message.split(/\n+/).filter(Boolean) });
      setNotice(
        result.hasil
          .map(
            (item) =>
              `${item.status}: ${item.klaim}${item.bukti ? ` — ${item.bukti}` : ""}`,
          )
          .concat(result.peringatan)
          .join("\n"),
      );
    } catch (reason) {
      setError(reason instanceof Error ? reason.message : String(reason));
    } finally {
      setBusy(false);
    }
  }

  async function insertDraftBlocks(blocks: WordBlock[]) {
    if (!blocks.length) {
      setError("Belum ada blok dokumen yang dapat dimasukkan.");
      return;
    }
    setBusy(true);
    setError("");
    setProgress("");
    try {
      await insertBlocksIntoWord(blocks, "insert", (completed, total) =>
        setProgress(`Mengetik ke Word: ${completed}/${total}`),
      );
      setCanUndo(true);
      setNotice("Blok dokumen dimasukkan bertahap ke posisi kursor di Word.");
    } catch (reason) {
      setError(reason instanceof Error ? reason.message : String(reason));
    } finally {
      setBusy(false);
      setProgress("");
    }
  }

  async function syncBibliography() {
    setBusy(true);
    setError("");
    setNotice("");
    try {
      const added = await sinkronkanDaftarPustaka(allCollectedReferences);
      setCanUndo(false);
      setNotice(
        added
          ? `${added} referensi DOI yang dikutip ditambahkan dan Daftar Pustaka diurutkan alfabetis (hanging indent 1,27 cm).`
          : "Daftar Pustaka disinkronkan; hanya referensi DOI yang benar-benar dikutip di naskah yang dicantumkan.",
      );
    } catch (reason) {
      setError(reason instanceof Error ? reason.message : String(reason));
    } finally {
      setBusy(false);
    }
  }

  async function auditDocument() {
    const confirmed = window.confirm(
      `Audit akan mengirim teks dokumen Word yang terbuka ke AI (${routeBadge.label}) untuk menilai koherensi BAB I–III dan saran parafrase (<20% UNM 2025). Lanjutkan?`,
    );
    if (!confirmed) return;

    setBusy(true);
    setError("");
    setNotice("");
    setAudit(null);
    try {
      const documentText = await readDocumentText();
      if (!documentText.trim()) {
        throw new Error("Dokumen Word kosong.");
      }
      if (documentText.length > 60_000) {
        throw new Error(
          "Dokumen melebihi batas audit 60.000 karakter; ringkas atau pilih naskah BAB I–III.",
        );
      }
      const auditResult = await postJson<AuditResponse>("/audit-document", {
        teks_dokumen: documentText,
      });
      syncRouteFromResponse(auditResult);
      setAudit(auditResult);
    } catch (reason) {
      setError(reason instanceof Error ? reason.message : String(reason));
    } finally {
      setBusy(false);
    }
  }

  async function undoTyping() {
    setBusy(true);
    setError("");
    setNotice("");
    try {
      await undoLastTyping();
      setCanUndo(false);
      setNotice("Pengetikan terakhir dari add-in dibatalkan seluruhnya.");
    } catch (reason) {
      setCanUndo(false);
      setError(reason instanceof Error ? reason.message : String(reason));
    } finally {
      setBusy(false);
    }
  }

  function resetConversation() {
    setMessages([]);
    setTurns([]);
    setPapers([]);
    setAudit(null);
    setActiveSteps(null);
    setError("");
    setNotice("");
    setProgress("");
  }

  function renderAgentSteps(steps: AgentStep[], title: string) {
    return (
      <div className="agent-steps" aria-label={title}>
        <div className="agent-steps-title">{title}</div>
        <ul className="agent-steps-list">
          {steps.map((step) => (
            <li key={step.id} className={`agent-step ${step.status}`}>
              <span className="step-marker">{stepMarker(step.status)}</span>
              <div className="step-content">
                <span className="step-label">{step.label}</span>
                {step.detail ? (
                  <small className="step-detail">{step.detail}</small>
                ) : null}
              </div>
            </li>
          ))}
        </ul>
      </div>
    );
  }

  return (
    <main className="app-shell">
      <header className="topbar">
        <div className="topbar-left">
          <div className="brand-mark">W</div>
          <div>
            <strong>Word Skripsi Agent</strong>
            <span>Copilot Skripsi UNM 2025</span>
          </div>
        </div>
        <div className="topbar-right">
          <button
            type="button"
            className={`route-indicator ${routeBadge.offline ? "offline" : routeBadge.route ? `route-${routeBadge.route}` : "checking"}`}
            onClick={() => void refreshHealthStatus()}
            title={
              routeBadge.detail
                ? `${routeBadge.label}${routeBadge.model ? ` (${routeBadge.model})` : ""} — ${routeBadge.detail}`
                : `${routeBadge.label}${routeBadge.model ? ` (${routeBadge.model})` : ""} — Klik untuk cek ulang`
            }
          >
            <span className="route-dot" aria-hidden="true" />
            {routeBadge.offline ? routeBadge.label : `Terhubung: ${routeBadge.label}`}
          </button>
          {turns.length > 0 && (
            <button
              className="reset-button"
              disabled={busy}
              onClick={resetConversation}
              title="Mulai percakapan baru"
            >
              Chat Baru
            </button>
          )}
        </div>
      </header>

      <section className="quick-actions" aria-label="Aksi cepat">
        <button
          disabled={busy}
          onClick={() =>
            void askAgent(
              "mulai lah dari membuat sampul sesuai panduan, data apa saja yang kamu butuhkan",
            )
          }
        >
          Buat Sampul UNM
        </button>
        <button
          disabled={busy}
          onClick={() =>
            void askAgent(
              "Bantu tulis sub-bab lanjutan sesuai fakta penelitian dan Pedoman UNM 2025.",
            )
          }
        >
          Tulis Sub-bab
        </button>
        <button disabled={busy} onClick={searchJournals}>
          Cari Jurnal Asli
        </button>
        <button disabled={busy} onClick={verifyGuideline}>
          Cek Pedoman / Fakta
        </button>
        <button
          disabled={busy}
          onClick={() => void askAgent("Rapikan Format UNM")}
        >
          Rapikan Format UNM
        </button>
        <button disabled={busy} onClick={auditDocument}>
          Audit BAB I–III
        </button>
        <button disabled={busy} onClick={syncBibliography}>
          Sinkronkan Daftar Pustaka
        </button>
        <button disabled={busy || !canUndo} onClick={undoTyping}>
          Undo Ketikan Terakhir
        </button>
      </section>

      <section className="conversation" aria-live="polite">
        {!turns.length && !activeSteps && !papers.length && !audit && !notice && (
          <div className="welcome">
            <h1>Siap membantu skripsi Anda</h1>
            <p>
              Diskusikan ide, minta susun Sampul &amp; Pengesahan UNM 2025,
              tulis BAB I–III, blok teks di Word untuk direvisi, atau cari jurnal
              asli ber-DOI.
            </p>
          </div>
        )}

        {turns.map((turn) => (
          <article
            key={turn.id}
            className={
              turn.role === "user" ? "chat-bubble user" : "response-card"
            }
          >
            {turn.role === "user" ? (
              <>
                <div className="bubble-header">Anda</div>
                <p className="bubble-text">{turn.text}</p>
                {(turn.selectionCharCount ||
                  turn.documentHeadingCount !== undefined) && (
                  <small className="bubble-meta">
                    {[
                      turn.documentHeadingCount !== undefined
                        ? `Konteks dokumen: ${turn.documentHeadingCount} heading`
                        : "",
                      turn.selectionCharCount
                        ? `Seleksi: ${turn.selectionCharCount} karakter`
                        : "",
                    ]
                      .filter(Boolean)
                      .join(" · ")}
                  </small>
                )}
              </>
            ) : (
              <>
                <div className="bubble-header">Word Skripsi Agent</div>
                {turn.steps &&
                  turn.steps.length > 0 &&
                  renderAgentSteps(turn.steps, "Rencana Eksekusi Agen")}
                <p className="response-text">{turn.text}</p>
                {turn.actionStatus && (
                  <p className="action-badge">{turn.actionStatus}</p>
                )}

                {turn.response &&
                  turn.response.daftar_sumber_terverifikasi.filter(
                    (source) => source.jenis === "artikel",
                  ).length > 0 && (
                    <div className="source-list">
                      <h3>Jurnal ber-DOI terverifikasi</h3>
                      {turn.response.daftar_sumber_terverifikasi
                        .filter((source) => source.jenis === "artikel")
                        .map((source, index) => (
                          <div
                            className="source"
                            key={`${source.judul}-${index}`}
                          >
                            <strong>{source.judul}</strong>
                            {source.authors?.length ? (
                              <span>
                                {source.authors.join(", ")}
                                {source.year ? ` · ${source.year}` : ""}
                              </span>
                            ) : null}
                            {source.journal && <span>{source.journal}</span>}
                            {source.doi && (
                              <a
                                href={
                                  source.url ?? `https://doi.org/${source.doi}`
                                }
                                target="_blank"
                                rel="noreferrer"
                              >
                                DOI: {source.doi}
                              </a>
                            )}
                            {source.sitasi_apa && (
                              <small>{source.sitasi_apa}</small>
                            )}
                          </div>
                        ))}
                    </div>
                  )}

                {turn.response &&
                  turn.response.blok_dokumen_word.length > 0 && (
                    <div className="draft-blocks">
                      <h3>Blok Dokumen Word</h3>
                      {turn.response.blok_dokumen_word.map((block, index) => (
                        <div
                          className={`draft ${block.tipe}`}
                          key={`${block.tipe}-${index}`}
                        >
                          {block.tipe === "tabel" ? (
                            <>
                              <strong>{block.judul_tabel}</strong>
                              <table className="preview-table">
                                <thead>
                                  <tr>
                                    {block.header?.map((cell, cellIndex) => (
                                      <th key={cellIndex}>{cell}</th>
                                    ))}
                                  </tr>
                                </thead>
                                <tbody>
                                  {block.baris?.map((row, rowIndex) => (
                                    <tr key={rowIndex}>
                                      {row.map((cell, cellIndex) => (
                                        <td key={cellIndex}>{cell}</td>
                                      ))}
                                    </tr>
                                  ))}
                                </tbody>
                              </table>
                            </>
                          ) : (
                            block.teks
                          )}
                        </div>
                      ))}
                      <button
                        className="primary-button"
                        disabled={busy}
                        onClick={() =>
                          void insertDraftBlocks(
                            turn.response!.blok_dokumen_word,
                          )
                        }
                      >
                        Ketik Ulang ke Posisi Kursor
                      </button>
                    </div>
                  )}

                {turn.response?.peringatan.map((warning, index) => (
                  <p className="warning" key={index}>
                    {warning}
                  </p>
                ))}
              </>
            )}
          </article>
        ))}

        {papers.length > 0 && (
          <div className="response-card">
            <h2>Artikel dengan DOI</h2>
            {papers.map((paper) => (
              <article className="paper" key={paper.doi}>
                <strong>{paper.title}</strong>
                <span>
                  {paper.authors.join(", ")}
                  {paper.year ? ` · ${paper.year}` : ""}
                </span>
                {paper.journal && <span>{paper.journal}</span>}
                <a
                  href={`https://doi.org/${paper.doi}`}
                  target="_blank"
                  rel="noreferrer"
                >
                  https://doi.org/{paper.doi}
                </a>
                {paper.abstract && <p>{paper.abstract}</p>}
                <small>Metadata: {paper.provider}</small>
              </article>
            ))}
          </div>
        )}

        {audit && (
          <article className="response-card audit-card">
            <h2>Audit naskah BAB I–III</h2>
            <p className="response-text">{audit.ringkasan}</p>
            <h3>Koherensi dan sitasi</h3>
            {[...audit.koherensi, ...audit.temuan_sitasi].map(
              (finding, index) => (
                <div className="audit-finding" key={`${finding.aspek}-${index}`}>
                  <strong>{finding.aspek}</strong>
                  <p>{finding.temuan}</p>
                  <small>Saran: {finding.saran}</small>
                </div>
              ),
            )}
            <h3>DOI yang terdeteksi</h3>
            <p className="response-text">
              {audit.doi_terdeteksi.join(", ") ||
                "Tidak ada pola DOI terdeteksi."}
            </p>
            {audit.saran_parafrase_berintegritas.map((suggestion, index) => (
              <div className="audit-finding" key={index}>
                <strong>Saran parafrase (&lt;20% UNM 2025)</strong>
                <p>
                  <em>{suggestion.teks_asli}</em>
                </p>
                <p>{suggestion.saran_parafrase}</p>
                <small>{suggestion.catatan_atribusi}</small>
              </div>
            ))}
            {audit.peringatan.map((warning, index) => (
              <p className="warning" key={index}>
                {warning}
              </p>
            ))}
          </article>
        )}

        {activeSteps && (
          <article className="response-card active-plan-card">
            <div className="bubble-header">Word Skripsi Agent</div>
            {renderAgentSteps(activeSteps, "Rencana Eksekusi Agen")}
          </article>
        )}

        {notice && <pre className="notice">{notice}</pre>}
        {progress && <p className="progress-status">{progress}</p>}
        {error && (
          <p className="error" role="alert">
            {error}
          </p>
        )}
        <div ref={bottomRef} />
      </section>

      <footer className="composer-wrap">
        {selectionText.trim() && (
          <div className="selection-badge" title={selectionText}>
            <span>
              {ignoreSelection ? "Pilihan diabaikan: " : "Teks dipilih "}
              ({selectionText.length} karakter):{" "}
              {selectionText.slice(0, 90)}
              {selectionText.length > 90 ? "…" : ""}
            </span>
            <button
              type="button"
              className="selection-toggle"
              onClick={() => setIgnoreSelection((prev) => !prev)}
            >
              {ignoreSelection ? "Gunakan" : "Abaikan"}
            </button>
          </div>
        )}
        <div className="composer">
          <div className="composer-main">
            <div className="upload-chips" aria-label="Lampiran">
              {uploads.map((item, index) => <span className="upload-chip" key={`${item.file.name}-${index}`} title={item.file.name}>
                {item.preview ? <img src={item.preview} alt="" /> : <span className="file-thumb">📎</span>}
                <button type="button" aria-label={`Hapus ${item.file.name}`} onClick={() => setUploads((items) => items.filter((_, i) => i !== index))}>×</button>
              </span>)}
            </div>
            <textarea
              aria-label="Pesan untuk asisten"
              placeholder="Perintahkan apa saja: buat sampul, tulis BAB I–III, revisi teks diblok, atau cari jurnal…"
              value={message}
              onChange={(event) => setMessage(event.target.value)}
              onFocus={() => { void readSelectionText().then(setSelectionText).catch(() => undefined); }}
              onKeyDown={(event) => { if (event.key === "Enter" && !event.shiftKey) { event.preventDefault(); void askAgent(); } }}
            />
          </div>
          <label className="attach-button" title="Lampirkan referensi">📎<input type="file" multiple accept=".pdf,.docx,.txt,.md,.png,.jpg,.jpeg" hidden onChange={async (event) => {
            const files = Array.from(event.target.files ?? []);
            if (!files.length) return;
            setError("");
            const prepared = await Promise.all(files.map(async (file) => ({ file: await resizeImageForUpload(file), preview: file.type.startsWith("image/") ? URL.createObjectURL(file) : undefined })));
            setUploads(prepared);
            const form = new FormData(); prepared.forEach(({ file }) => form.append("files", file));
            try {
              const response = await fetch("/api/upload-context", { method: "POST", body: form });
              if (!response.ok) throw new Error("Gagal membaca file referensi.");
              const payload = await response.json() as { konteks_upload: string; lampiran_ids?: string[] };
              setUploadContext(payload.konteks_upload);
              setAttachmentIds(payload.lampiran_ids ?? []);
            } catch (reason) { setError(reason instanceof Error ? reason.message : String(reason)); }
          }} /></label>
          <button
            className="send-button"
            disabled={busy || !message.trim()}
            onClick={() => void askAgent()}
          >
            {busy ? "…" : "Kirim"}
          </button>
        </div>
        <small>
          Terhubung: {routeBadge.label}
          {routeBadge.model ? ` (${routeBadge.model})` : ""} · sitasi jurnal
          hanya menggunakan DOI asli dari OpenAlex/Crossref.
        </small>
      </footer>
    </main>
  );
}
