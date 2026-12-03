export type WordBlockType =
  | "sampul_judul"
  | "sampul_teks"
  | "pengesahan_teks"
  | "judul_bab"
  | "sub_bab"
  | "sub_sub_bab"
  | "paragraf"
  | "poin_bernomor"
  | "gambar"
  | "daftar_pustaka"
  | "tabel";

export interface WordBlock {
  tipe: WordBlockType;
  teks: string;
  judul_tabel?: string;
  header?: string[];
  baris?: string[][];
  base64_gambar?: string;
  nomor_gambar?: string;
  keterangan_gambar?: string;
  lebar_pt?: number;
}

export type WordActionMode = "insert" | "replace_selection";

export interface BibliographyReference {
  doi: string;
  judul: string;
  authors?: string[];
  year?: number | null;
  journal?: string | null;
  sitasi_apa?: string | null;
}

export interface BibliographySyncOptions {
  throwIfEmpty?: boolean;
}

interface UndoSnapshot {
  beforeHash: number;
  afterHash: number;
  maxUndoSteps: number;
}

const pointsPerCentimeter = 72 / 2.54;
const indent127Cm = 1.27 * pointsPerCentimeter; // 36 pt = exact 1.27 cm
const bodyLineSpacing = 18; // 1.5 lines at 12pt
const singleLineSpacing = 12; // 1.0 line at 12pt

let lastUndoSnapshot: UndoSnapshot | null = null;

function assertOfficeAvailable(): void {
  if (typeof Office === "undefined" || !Office.context?.host) {
    throw new Error("Office.js tidak tersedia. Buka add-in dari Microsoft Word.");
  }
  if (!Office.context.requirements.isSetSupported("WordApi", "1.5")) {
    throw new Error(
      "Fitur Word Agent memerlukan Microsoft Word dengan WordApi 1.5 atau lebih baru.",
    );
  }
}

function normalizeText(text: string): string {
  return text.replace(/\s+/g, " ").trim();
}

function hashText(text: string): number {
  let hash = 2166136261;
  for (let index = 0; index < text.length; index += 1) {
    hash ^= text.charCodeAt(index);
    hash = Math.imul(hash, 16777619);
  }
  return hash >>> 0;
}

function setDocumentMargins(sections: Word.Section[]): void {
  for (const section of sections) {
    section.pageSetup.topMargin = 4 * pointsPerCentimeter;
    section.pageSetup.leftMargin = 4 * pointsPerCentimeter;
    section.pageSetup.bottomMargin = 3 * pointsPerCentimeter;
    section.pageSetup.rightMargin = 3 * pointsPerCentimeter;
  }
}

function normalizeNumberedPoint(text: string): string {
  return text
    .trim()
    .replace(/^(\d+(?:\.\d+)*)\.\s*([^\s\d])/, "$1. $2")
    .replace(/^(\d+(?:\.\d+)*)\)\s*(\S)/, "$1) $2");
}

function prepareBlocks(blocks: WordBlock[]): WordBlock[] {
  let subheadingIndex = 0;
  const prepared: WordBlock[] = [];

  for (const block of blocks) {
    if (block.tipe === "gambar") {
      if (block.base64_gambar?.trim() && block.keterangan_gambar?.trim()) prepared.push(block);
      continue;
    }

    if (block.tipe === "tabel") {
      if (block.judul_tabel?.trim() && block.header?.length) {
        prepared.push({
          ...block,
          judul_tabel: block.judul_tabel.trim().replace(/\.+$/, ""),
        });
      }
      continue;
    }

    if (!block.teks.trim()) continue;

    if (block.tipe === "sampul_judul") {
      const lines = block.teks
        .split(/\r?\n/)
        .map((line) => line.trim())
        .filter(Boolean);
      prepared.push(
        ...lines.map((line) => ({
          ...block,
          teks: line.toLocaleUpperCase("id-ID"),
        })),
      );
      continue;
    }

    if (block.tipe === "sampul_teks" || block.tipe === "pengesahan_teks") {
      const lines = block.teks
        .split(/\r?\n/)
        .map((line) => line.trim())
        .filter(Boolean);
      prepared.push(...lines.map((line) => ({ ...block, teks: line })));
      continue;
    }

    if (block.tipe === "judul_bab") {
      subheadingIndex = 0;
      const lines = block.teks
        .split(/\r?\n/)
        .map((line) => line.trim())
        .filter(Boolean);
      prepared.push(
        ...lines.map((line) => ({
          ...block,
          teks: line.toLocaleUpperCase("id-ID"),
        })),
      );
      continue;
    }

    if (block.tipe === "sub_bab") {
      const trimmed = block.teks.trim().replace(/\s+\.$/, "");
      const explicitLetter = trimmed.match(/^([A-Z])\.\s+(.+)$/);
      if (explicitLetter) {
        subheadingIndex = explicitLetter[1].charCodeAt(0) - 64;
        prepared.push({ ...block, teks: `${explicitLetter[1]}. ${explicitLetter[2].trim()}` });
      } else {
        const letter = String.fromCharCode(65 + subheadingIndex++);
        const heading = trimmed.replace(/^(?:[A-Z]\.\s*|\d+(?:\.\d+)*\.?\s*)/i, "");
        prepared.push({ ...block, teks: `${letter}. ${heading}` });
      }
      continue;
    }

    if (block.tipe === "sub_sub_bab") {
      prepared.push({ ...block, teks: block.teks.trim().replace(/\s+\.$/, "") });
      continue;
    }

    if (block.tipe === "paragraf" || block.tipe === "poin_bernomor" || block.tipe === "daftar_pustaka") {
      const paragraphs = block.teks
        .split(/\r?\n+/)
        .map((paragraph) =>
          block.tipe === "poin_bernomor"
            ? normalizeNumberedPoint(paragraph)
            : paragraph.trim(),
        )
        .filter(Boolean);
      prepared.push(...paragraphs.map((teks) => ({ ...block, teks })));
      continue;
    }

    prepared.push(block);
  }

  return prepared;
}

function applyBlockFormatting(
  paragraph: Word.Paragraph,
  text: string,
  blockType: WordBlockType,
): void {
  const normalized = text.trim();
  paragraph.font.name = "Times New Roman";
  paragraph.spaceBefore = 0;
  paragraph.spaceAfter = 0;

  if (blockType === "sampul_judul") {
    paragraph.font.size = /^TUGAS\s+AKHIR$/i.test(normalized) ? 16 : 14;
    paragraph.font.bold = true;
    paragraph.alignment = Word.Alignment.centered;
    paragraph.lineSpacing = bodyLineSpacing;
    paragraph.firstLineIndent = 0;
    paragraph.leftIndent = 0;
    return;
  }

  if (blockType === "sampul_teks") {
    paragraph.font.size = 12;
    paragraph.font.bold = true;
    paragraph.alignment = Word.Alignment.centered;
    paragraph.lineSpacing = bodyLineSpacing;
    paragraph.firstLineIndent = 0;
    paragraph.leftIndent = 0;
    return;
  }

  if (blockType === "pengesahan_teks") {
    paragraph.font.size = 12;
    paragraph.font.bold = /^(?:HALAMAN\s+PENGESAHAN|PENGESAHAN\b|LEMBAR\s+PENGESAHAN)/i.test(
      normalized,
    );
    paragraph.alignment = /^(?:HALAMAN\s+PENGESAHAN|PENGESAHAN\b|LEMBAR\s+PENGESAHAN|Mengetahui)/i.test(
      normalized,
    )
      ? Word.Alignment.centered
      : Word.Alignment.left;
    paragraph.lineSpacing = singleLineSpacing;
    paragraph.firstLineIndent = 0;
    paragraph.leftIndent = 0;
    return;
  }

  if (blockType === "judul_bab") {
    paragraph.font.size = 14;
    paragraph.font.bold = true;
    paragraph.alignment = Word.Alignment.centered;
    paragraph.lineSpacing = bodyLineSpacing;
    paragraph.firstLineIndent = 0;
    paragraph.leftIndent = 0;
    return;
  }

  if (blockType === "sub_bab" || blockType === "sub_sub_bab") {
    paragraph.font.size = 12;
    paragraph.font.bold = true;
    paragraph.alignment = Word.Alignment.left;
    paragraph.lineSpacing = bodyLineSpacing;
    paragraph.firstLineIndent = 0;
    paragraph.leftIndent = 0;
    return;
  }

  if (blockType === "poin_bernomor") {
    paragraph.font.size = 12;
    paragraph.font.bold = false;
    paragraph.alignment = Word.Alignment.justified;
    paragraph.lineSpacing = bodyLineSpacing;
    paragraph.firstLineIndent = 0;
    paragraph.leftIndent = indent127Cm;
    return;
  }

  if (blockType === "daftar_pustaka") {
    paragraph.font.size = 12;
    paragraph.font.bold = false;
    paragraph.alignment = Word.Alignment.left;
    paragraph.lineSpacing = singleLineSpacing;
    paragraph.firstLineIndent = -indent127Cm;
    paragraph.leftIndent = indent127Cm;
    return;
  }

  // Default: paragraf isi UNM 2025
  paragraph.font.size = 12;
  paragraph.font.bold = false;
  paragraph.alignment = Word.Alignment.justified;
  paragraph.lineSpacing = bodyLineSpacing;
  paragraph.firstLineIndent = indent127Cm;
  paragraph.leftIndent = 0;
}

function delay(milliseconds: number): Promise<void> {
  return new Promise((resolve) => window.setTimeout(resolve, milliseconds));
}

export async function readSelectionText(): Promise<string> {
  assertOfficeAvailable();
  return Word.run(async (context) => {
    const selection = context.document.getSelection();
    selection.load("text");
    await context.sync();
    return selection.text;
  });
}

export interface ActiveDocumentContext {
  headings: string[];
  recentTextBeforeCursor: string;
  summary: string;
}

export async function readDocumentText(): Promise<string> {
  assertOfficeAvailable();
  return Word.run(async (context) => {
    const documentRange = context.document.body.getRange();
    documentRange.load("text");
    await context.sync();
    return documentRange.text;
  });
}

function isDetectedHeading(paragraph: Word.Paragraph): boolean {
  const normalized = paragraph.text.trim();
  if (!normalized || normalized.length > 160) return false;
  if (isMajorChapterHeading(normalized)) return true;
  if (
    /^(?:PROPOSAL\s+PENELITIAN|TUGAS\s+AKHIR|SKRIPSI|HALAMAN\s+PENGESAHAN|LEMBAR\s+PENGESAHAN)\b/i.test(
      normalized,
    )
  ) {
    return true;
  }
  if (/^[A-Z]\.\s+\S+/.test(normalized)) return true;
  if (/^(?:Heading|Judul)/i.test(paragraph.style ?? "")) return true;
  if (paragraph.font?.bold === true && /^\d+(?:\.\d+)*\.?\s+\S+/.test(normalized)) {
    return true;
  }
  return false;
}

export async function bacaKonteksDokumenAktif(): Promise<ActiveDocumentContext> {
  assertOfficeAvailable();
  return Word.run(async (context) => {
    const body = context.document.body;
    const paragraphs = body.paragraphs;
    const bodyRange = body.getRange();
    const selection = context.document.getSelection();
    paragraphs.load("items/text,items/style,items/font/bold");
    bodyRange.load("text");
    await context.sync();

    const headings: string[] = [];
    for (const paragraph of paragraphs.items) {
      if (isDetectedHeading(paragraph)) {
        headings.push(normalizeText(paragraph.text));
      }
      if (headings.length >= 60) break;
    }

    let beforeCursorRaw = "";
    try {
      const beforeCursorRange = body
        .getRange(Word.RangeLocation.start)
        .expandTo(selection.getRange(Word.RangeLocation.start));
      beforeCursorRange.load("text");
      await context.sync();
      beforeCursorRaw = beforeCursorRange.text;
    } catch {
      beforeCursorRaw = bodyRange.text;
    }

    const recentTextBeforeCursor = beforeCursorRaw.slice(-1500).trim();
    const headingSection = headings.length
      ? headings.map((heading) => `- ${heading}`).join("\n")
      : "- (Belum ada heading bab/sub-bab)";
    const textSection = recentTextBeforeCursor || "(Dokumen masih kosong sebelum kursor)";

    const summary = [
      "Kerangka Heading Dokumen:",
      headingSection,
      "",
      "1.500 Karakter Terakhir Sebelum Kursor:",
      textSection,
    ]
      .join("\n")
      .slice(0, 5800);

    return {
      headings,
      recentTextBeforeCursor,
      summary,
    };
  });
}

function isMajorChapterHeading(text: string): boolean {
  const normalized = text.trim();
  return (
    /^BAB\s+(?:[IVXLCDM]+|\d+)\b/i.test(normalized) ||
    /^(?:PENDAHULUAN|TINJAUAN\s+PUSTAKA|METODE\s+PENELITIAN|HASIL(?:\s+PENELITIAN)?\s+DAN\s+PEMBAHASAN|KESIMPULAN\s+DAN\s+SARAN|DAFTAR\s+PUSTAKA|DAFTAR\s+ISI|DAFTAR\s+TABEL|DAFTAR\s+GAMBAR|JADWAL\s+PENELITIAN|LAMPIRAN(?:-LAMPIRAN)?)$/i.test(
      normalized,
    )
  );
}

export async function formatSeluruhDokumenUNM(): Promise<void> {
  assertOfficeAvailable();
  lastUndoSnapshot = null;

  await Word.run(async (context) => {
    const sections = context.document.sections;
    const paragraphs = context.document.body.paragraphs;
    const tables = context.document.body.tables;
    const tableParagraphs: Word.ParagraphCollection[] = [];
    sections.load("items");
    paragraphs.load("items/text");
    tables.load("items");
    await context.sync();

    setDocumentMargins(sections.items);

    let region: "cover" | "approval" | "body" | "bibliography" = "body";
    const firstNonEmpty = paragraphs.items.find((p) => p.text.trim().length > 0)?.text.trim() ?? "";
    if (/^(?:PROPOSAL\s+PENELITIAN|TUGAS\s+AKHIR|SKRIPSI)$/i.test(firstNonEmpty)) {
      region = "cover";
    }

    for (const paragraph of paragraphs.items) {
      const normalized = paragraph.text.trim();
      if (!normalized) {
        paragraph.spaceBefore = 0;
        paragraph.spaceAfter = 0;
        continue;
      }

      if (/^(?:HALAMAN\s+PENGESAHAN|PENGESAHAN\b|LEMBAR\s+PENGESAHAN)/i.test(normalized)) {
        region = "approval";
        applyBlockFormatting(paragraph, normalized, "pengesahan_teks");
        continue;
      }
      if (/^DAFTAR\s+PUSTAKA$/i.test(normalized)) {
        region = "bibliography";
        applyBlockFormatting(paragraph, normalized, "judul_bab");
        continue;
      }
      if (isMajorChapterHeading(normalized)) {
        region = /^LAMPIRAN\b/i.test(normalized) ? "body" : "body";
        applyBlockFormatting(paragraph, normalized, "judul_bab");
        continue;
      }

      if (region === "cover") {
        const isCoverTitle = /^(?:PROPOSAL\s+PENELITIAN|TUGAS\s+AKHIR|SKRIPSI)$/i.test(
          normalized,
        );
        applyBlockFormatting(
          paragraph,
          normalized,
          isCoverTitle ? "sampul_judul" : "sampul_teks",
        );
        continue;
      }

      if (region === "approval") {
        applyBlockFormatting(paragraph, normalized, "pengesahan_teks");
        continue;
      }

      if (region === "bibliography") {
        applyBlockFormatting(paragraph, normalized, "daftar_pustaka");
        continue;
      }

      if (/^[A-Z]\.\s+\S+/.test(normalized)) {
        applyBlockFormatting(paragraph, normalized, "sub_bab");
        continue;
      }

      if (/^Tabel\s+\d+(?:\.\d+)?\b/i.test(normalized)) {
        paragraph.font.name = "Times New Roman";
        paragraph.font.size = 12;
        paragraph.font.bold = false;
        paragraph.alignment = Word.Alignment.left;
        paragraph.lineSpacing = singleLineSpacing;
        paragraph.firstLineIndent = 0;
        paragraph.leftIndent = 0;
        paragraph.spaceBefore = 0;
        paragraph.spaceAfter = 0;
        continue;
      }

      applyBlockFormatting(paragraph, normalized, "paragraf");
    }

    for (const table of tables.items) {
      table.styleBuiltIn = "TableGrid";
      table.font.name = "Times New Roman";
      table.font.size = 12;
      table.headerRowCount = 1;
      const paragraphsInTable = table.getRange().paragraphs;
      paragraphsInTable.load("items");
      tableParagraphs.push(paragraphsInTable);
    }
    await context.sync();

    for (let tableIndex = 0; tableIndex < tables.items.length; tableIndex += 1) {
      const paragraphsInTable = tableParagraphs[tableIndex];
      for (const paragraph of paragraphsInTable.items) {
        paragraph.font.name = "Times New Roman";
        paragraph.font.size = 12;
        paragraph.font.bold = false;
        paragraph.alignment = Word.Alignment.left;
        paragraph.lineSpacing = singleLineSpacing;
        paragraph.firstLineIndent = 0;
        paragraph.leftIndent = 0;
        paragraph.spaceBefore = 0;
        paragraph.spaceAfter = 0;
      }
      tables.items[tableIndex].rows.getFirst().font.bold = true;
    }
    await context.sync();
  });
}

export async function insertBlocksIntoWord(
  blocks: WordBlock[],
  mode: WordActionMode = "insert",
  onProgress?: (completed: number, total: number) => void,
  expectedSelectionText?: string,
): Promise<void> {
  assertOfficeAvailable();
  const contentBlocks = prepareBlocks(blocks);
  if (!contentBlocks.length && mode !== "replace_selection") {
    throw new Error("Tidak ada blok dokumen untuk dimasukkan ke Word.");
  }
  lastUndoSnapshot = null;

  await Word.run(async (context) => {
    const sections = context.document.sections;
    sections.load("items");
    const body = context.document.body;
    const bodyParagraphs = body.paragraphs;
    bodyParagraphs.load("items/text");
    const selection = context.document.getSelection();
    selection.load("text");
    const currentParagraph = selection.paragraphs.getFirst();
    currentParagraph.load("text");
    const beforeRange = body.getRange();
    beforeRange.load("text");
    await context.sync();

    const beforeHash = hashText(beforeRange.text);

    if (mode === "replace_selection") {
      if (!selection.text.trim()) {
        throw new Error("Pilihan Word sudah kosong; teks tidak diubah.");
      }
      if (
        expectedSelectionText &&
        normalizeText(selection.text) !== normalizeText(expectedSelectionText)
      ) {
        throw new Error(
          "Pilihan Word berubah saat revisi diproses. Tidak ada teks yang diganti.",
        );
      }
    }

    setDocumentMargins(sections.items);
    await context.sync();

    const total = contentBlocks.length || 1;
    let undoStepBudget = 2;

    if (!contentBlocks.length && mode === "replace_selection") {
      selection.delete();
      await context.sync();
      undoStepBudget += 2;
      onProgress?.(1, 1);
    }

    let anchorRange: Word.Range | undefined;
    const startingParagraphIsEmpty = !currentParagraph.text.trim();
    const initialNonEmpty = bodyParagraphs.items.some((p) => p.text.trim().length > 0);
    let bodyHasContent = initialNonEmpty;
    let canReuseInitialEmptyParagraph =
      mode === "insert" &&
      !initialNonEmpty &&
      bodyParagraphs.items.length === 1 &&
      !bodyParagraphs.items[0].text.trim();
    let trailingHasPageBreak = Boolean(
      bodyParagraphs.items[bodyParagraphs.items.length - 1]?.text.includes("\f"),
    );

    for (let index = 0; index < contentBlocks.length; index += 1) {
      const block = contentBlocks[index];

      if (mode === "insert") {
        if (block.tipe === "gambar") {
          let imageParagraph: Word.Paragraph;
          if (canReuseInitialEmptyParagraph) {
            imageParagraph = bodyParagraphs.items[0];
            canReuseInitialEmptyParagraph = false;
          } else {
            imageParagraph = body.insertParagraph("", Word.InsertLocation.end);
          }
          const picture = imageParagraph.insertInlinePictureFromBase64(
            block.base64_gambar!.replace(/^data:image\/[^;]+;base64,/, ""),
            Word.InsertLocation.start,
          );
          picture.width = Math.min(block.lebar_pt ?? 400, 400);
          imageParagraph.alignment = Word.Alignment.centered;
          await context.sync();

          const caption = body.insertParagraph(
            block.keterangan_gambar!.trim(),
            Word.InsertLocation.end,
          );
          caption.font.name = "Times New Roman";
          caption.font.size = 11;
          caption.alignment = Word.Alignment.centered;
          caption.lineSpacing = singleLineSpacing;
          caption.getRange().select();
          await context.sync();
          bodyHasContent = true;
          trailingHasPageBreak = false;
          undoStepBudget += 4;
          onProgress?.(index + 1, total);
          await delay(85);
          continue;
        }

        if (block.tipe === "tabel") {
          const captionText = block.judul_tabel?.trim() ?? "";
          let captionParagraph: Word.Paragraph;
          if (canReuseInitialEmptyParagraph) {
            const filled = bodyParagraphs.items[0].insertText(
              captionText,
              Word.InsertLocation.replace,
            );
            const filledParagraphs = filled.paragraphs;
            filledParagraphs.load("items");
            await context.sync();
            captionParagraph = filledParagraphs.items[0];
            canReuseInitialEmptyParagraph = false;
          } else {
            captionParagraph = body.insertParagraph(captionText, Word.InsertLocation.end);
          }
          captionParagraph.font.name = "Times New Roman";
          captionParagraph.font.size = 12;
          captionParagraph.font.bold = false;
          captionParagraph.alignment = Word.Alignment.left;
          captionParagraph.lineSpacing = singleLineSpacing;
          captionParagraph.firstLineIndent = 0;
          captionParagraph.leftIndent = 0;
          captionParagraph.spaceBefore = 0;
          captionParagraph.spaceAfter = 0;
          await context.sync();

          const rows = [block.header ?? [], ...(block.baris ?? [])];
          const table = body.insertTable(
            rows.length,
            block.header?.length ?? 0,
            Word.InsertLocation.end,
            rows,
          );
          table.styleBuiltIn = "TableGrid";
          table.headerRowCount = 1;
          table.font.name = "Times New Roman";
          table.font.size = 12;
          const tableParagraphs = table.getRange().paragraphs;
          tableParagraphs.load("items");
          await context.sync();
          for (const paragraph of tableParagraphs.items) {
            paragraph.font.name = "Times New Roman";
            paragraph.font.size = 12;
            paragraph.font.bold = false;
            paragraph.alignment = Word.Alignment.left;
            paragraph.lineSpacing = singleLineSpacing;
            paragraph.firstLineIndent = 0;
            paragraph.leftIndent = 0;
            paragraph.spaceBefore = 0;
            paragraph.spaceAfter = 0;
          }
          table.rows.getFirst().font.bold = true;
          table.getRange(Word.RangeLocation.after).select();
          await context.sync();
          bodyHasContent = true;
          trailingHasPageBreak = false;
          undoStepBudget += 6;
          onProgress?.(index + 1, total);
          await delay(85);
          continue;
        }

        if (block.tipe === "judul_bab" && bodyHasContent && !trailingHasPageBreak) {
          body.insertBreak(Word.BreakType.page, Word.InsertLocation.end);
          await context.sync();
          trailingHasPageBreak = true;
        }

        let paragraph: Word.Paragraph;
        if (canReuseInitialEmptyParagraph) {
          const filled = bodyParagraphs.items[0].insertText(
            block.teks,
            Word.InsertLocation.replace,
          );
          const filledParagraphs = filled.paragraphs;
          filledParagraphs.load("items");
          await context.sync();
          paragraph = filledParagraphs.items[0];
          canReuseInitialEmptyParagraph = false;
        } else {
          paragraph = body.insertParagraph(block.teks, Word.InsertLocation.end);
        }
        applyBlockFormatting(paragraph, block.teks, block.tipe);
        paragraph.getRange().select();
        await context.sync();
        bodyHasContent = true;
        trailingHasPageBreak = false;
        undoStepBudget += 4;
        onProgress?.(index + 1, total);
        await delay(85);
        continue;
      }

      if (block.tipe === "gambar") {
        const target = anchorRange ?? currentParagraph.getRange();
        const imageParagraph = target.insertParagraph("", Word.InsertLocation.after);
        const picture = imageParagraph.insertInlinePictureFromBase64(
          block.base64_gambar!.replace(/^data:image\/[^;]+;base64,/, ""),
          Word.InsertLocation.start,
        );
        picture.width = Math.min(block.lebar_pt ?? 400, 400);
        imageParagraph.alignment = Word.Alignment.centered;
        const caption = imageParagraph.insertParagraph(
          block.keterangan_gambar!.trim(),
          Word.InsertLocation.after,
        );
        caption.font.name = "Times New Roman";
        caption.font.size = 11;
        caption.alignment = Word.Alignment.centered;
        caption.lineSpacing = singleLineSpacing;
        anchorRange = caption.getRange();
        anchorRange.select();
        await context.sync();
        onProgress?.(index + 1, total);
        await delay(85);
        continue;
      }

      if (block.tipe === "tabel") {
        const captionText = block.judul_tabel?.trim() ?? "";
        let captionParagraph: Word.Paragraph;
        if (!anchorRange && mode === "replace_selection") {
          const replaced = selection.insertText(captionText, Word.InsertLocation.replace);
          const replacedParagraphs = replaced.paragraphs;
          replacedParagraphs.load("items");
          await context.sync();
          captionParagraph = replacedParagraphs.items[0];
        } else if (!anchorRange && startingParagraphIsEmpty) {
          const filled = currentParagraph.insertText(captionText, Word.InsertLocation.replace);
          const filledParagraphs = filled.paragraphs;
          filledParagraphs.load("items");
          await context.sync();
          captionParagraph = filledParagraphs.items[0];
        } else {
          const target = anchorRange ?? currentParagraph.getRange();
          captionParagraph = target.insertParagraph(captionText, Word.InsertLocation.after);
        }

        captionParagraph.font.name = "Times New Roman";
        captionParagraph.font.size = 12;
        captionParagraph.font.bold = false;
        captionParagraph.alignment = Word.Alignment.left;
        captionParagraph.lineSpacing = singleLineSpacing;
        captionParagraph.firstLineIndent = 0;
        captionParagraph.leftIndent = 0;
        captionParagraph.spaceBefore = 0;
        captionParagraph.spaceAfter = 0;

        const rows = [block.header ?? [], ...(block.baris ?? [])];
        const table = captionParagraph.insertTable(
          rows.length,
          block.header?.length ?? 0,
          Word.InsertLocation.after,
          rows,
        );
        table.styleBuiltIn = "TableGrid";
        table.headerRowCount = 1;
        table.font.name = "Times New Roman";
        table.font.size = 12;
        const tableParagraphs = table.getRange().paragraphs;
        tableParagraphs.load("items");
        await context.sync();
        for (const paragraph of tableParagraphs.items) {
          paragraph.font.name = "Times New Roman";
          paragraph.font.size = 12;
          paragraph.font.bold = false;
          paragraph.alignment = Word.Alignment.left;
          paragraph.lineSpacing = singleLineSpacing;
          paragraph.firstLineIndent = 0;
          paragraph.leftIndent = 0;
          paragraph.spaceBefore = 0;
          paragraph.spaceAfter = 0;
        }
        table.rows.getFirst().font.bold = true;
        anchorRange = table.getRange(Word.RangeLocation.after);
        anchorRange.select();
        await context.sync();
        undoStepBudget += 6;
      } else {
        let paragraph: Word.Paragraph;
        if (!anchorRange && mode === "replace_selection") {
          const replaced = selection.insertText(block.teks, Word.InsertLocation.replace);
          const replacedParagraphs = replaced.paragraphs;
          replacedParagraphs.load("items");
          await context.sync();
          for (const item of replacedParagraphs.items) {
            applyBlockFormatting(item, block.teks, block.tipe);
          }
          paragraph = replacedParagraphs.items[replacedParagraphs.items.length - 1];
        } else if (!anchorRange && startingParagraphIsEmpty) {
          const filled = currentParagraph.insertText(block.teks, Word.InsertLocation.replace);
          const filledParagraphs = filled.paragraphs;
          filledParagraphs.load("items");
          await context.sync();
          paragraph = filledParagraphs.items[0];
          applyBlockFormatting(paragraph, block.teks, block.tipe);
        } else {
          const target = anchorRange ?? currentParagraph.getRange();
          paragraph = target.insertParagraph(block.teks, Word.InsertLocation.after);
          applyBlockFormatting(paragraph, block.teks, block.tipe);
        }

        anchorRange = paragraph.getRange();
        anchorRange.select();
        await context.sync();
        undoStepBudget += 4;
      }

      onProgress?.(index + 1, total);
      await delay(85);
    }

    const afterRange = context.document.body.getRange();
    afterRange.load("text");
    await context.sync();
    const afterHash = hashText(afterRange.text);
    if (afterHash !== beforeHash) {
      lastUndoSnapshot = {
        beforeHash,
        afterHash,
        maxUndoSteps: Math.min(undoStepBudget, 120),
      };
    }
  });
}

function normalizeDoi(value: string): string {
  return value
    .trim()
    .replace(/^https?:\/\/(?:dx\.)?doi\.org\//i, "")
    .replace(/[.,;:)\]}>'"]+$/, "")
    .toLocaleLowerCase("en-US");
}

function formatAuthor(name: string): string {
  const cleaned = name.trim().replace(/\s+/g, " ");
  if (!cleaned || cleaned.includes(",")) return cleaned;
  const parts = cleaned.split(" ");
  if (parts.length === 1) return cleaned;
  const surname = parts.pop();
  const initials = parts.map((part) => `${part[0].toLocaleUpperCase("en-US")}.`);
  return `${surname}, ${initials.join(" ")}`;
}

function formatReference(reference: BibliographyReference): string {
  if (reference.sitasi_apa?.trim()) return reference.sitasi_apa.trim();
  const year = reference.year ? `(${reference.year}).` : "(n.d.).";
  const doiUrl = `https://doi.org/${normalizeDoi(reference.doi)}`;
  if (!reference.authors?.length) {
    return `${reference.judul}. ${year}${reference.journal ? ` ${reference.journal}.` : ""} ${doiUrl}`;
  }
  const authors = reference.authors.map(formatAuthor);
  const authorText =
    authors.length === 1
      ? authors[0]
      : authors.length === 2
        ? `${authors[0]} & ${authors[1]}`
        : `${authors.slice(0, -1).join(", ")}, & ${authors[authors.length - 1]}`;
  return `${authorText} ${year} ${reference.judul}.${reference.journal ? ` ${reference.journal}.` : ""} ${doiUrl}`;
}

function referenceSortKey(text: string): string {
  const surname = text.match(/^([^,.\s]+),/);
  return (surname?.[1] ?? text.split(/\s+/)[0]).toLocaleLowerCase("id-ID");
}

function doiInText(text: string): string | null {
  const match = text.match(/10\.\d{4,9}\/[^\s<>{}\[\]"']+/i);
  return match ? normalizeDoi(match[0]) : null;
}

function isNextMajorHeading(text: string): boolean {
  return /^(?:BAB\s+(?:[IVXLCDM]+|\d+)\b|LAMPIRAN\b|DAFTAR\s+(?:TABEL|GAMBAR|LAMPIRAN)\b)/i.test(
    text.trim(),
  );
}

function foldAscii(value: string): string {
  return value.normalize("NFD").replace(/[\u0300-\u036f]/g, "");
}

function escapeRegExp(value: string): string {
  return value.replace(/[.*+?^${}()|[\]\\]/g, "\\$&");
}

function extractSurnameFromAuthorString(author?: string | null): string | null {
  const cleaned = (author ?? "").trim().replace(/\s+/g, " ");
  if (!cleaned) return null;
  let surnamePart = "";
  if (cleaned.includes(",")) {
    surnamePart = cleaned.split(",")[0].trim();
  } else {
    const tokens = cleaned
      .split(" ")
      .filter((token) => !/^(?:jr|sr|ii|iii|iv)\.?$/i.test(token));
    surnamePart = tokens.length ? tokens[tokens.length - 1].replace(/[.,]+$/, "") : "";
  }
  return surnamePart.length >= 2 ? surnamePart : null;
}

function extractFirstAuthorSurname(reference: BibliographyReference): string | null {
  const fromAuthors = extractSurnameFromAuthorString(reference.authors?.[0]);
  if (fromAuthors) return fromAuthors;
  const apa = reference.sitasi_apa?.trim();
  if (!apa) return null;
  const beforeYear = apa.split(/\(\s*(?:19|20)\d{2}/)[0].trim();
  const firstSegment = beforeYear.split(/\s*&\s*|\s*,\s*(?=[A-Z]\.)/)[0].trim();
  return extractSurnameFromAuthorString(firstSegment);
}

function extractReferenceYear(reference: BibliographyReference): string | null {
  if (reference.year && /^\d{4}$/.test(String(reference.year))) {
    return String(reference.year);
  }
  const apaMatch = reference.sitasi_apa?.match(/\(\s*((?:19|20)\d{2})[a-z]?\s*\)/i);
  return apaMatch?.[1] ?? null;
}

function isSurnameAndYearCitedInBody(
  surname: string,
  year: string,
  bodyText: string,
): boolean {
  const foldedBody = foldAscii(bodyText);
  const foldedSurname = foldAscii(surname).trim();
  if (!foldedSurname || !/^\d{4}$/.test(year)) return false;

  const surnameVariants = [foldedSurname];
  const surnameParts = foldedSurname.split(/\s+/).filter(Boolean);
  if (surnameParts.length > 1) {
    const tail = surnameParts[surnameParts.length - 1];
    if (tail.length >= 3) surnameVariants.push(tail);
  }
  const surnameRegexPart = surnameVariants.map(escapeRegExp).join("|");
  const surnameWordRegex = new RegExp(`\\b(?:${surnameRegexPart})\\b`, "i");
  const yearWordRegex = new RegExp(`\\b${escapeRegExp(year)}[a-z]?\\b`, "i");

  const parenMatches = foldedBody.matchAll(/\(([^()\n]{2,300})\)/g);
  for (const match of parenMatches) {
    const segments = match[1].split(";");
    for (const segment of segments) {
      if (surnameWordRegex.test(segment) && yearWordRegex.test(segment)) {
        return true;
      }
    }
  }

  const narrativeParenRegex = new RegExp(
    `\\b(?:${surnameRegexPart})\\b(?:\\s+(?:dkk\\.?|et\\s+al\\.?|(?:&|dan)\\s+[A-Za-z.'\\-\\s]{2,40}))?\\s*\\(\\s*${escapeRegExp(year)}[a-z]?\\b`,
    "i",
  );
  if (narrativeParenRegex.test(foldedBody)) {
    return true;
  }

  const narrativeClauseRegex = new RegExp(
    `\\b(?:${surnameRegexPart})\\b[^.;\\n]{0,45}\\b${escapeRegExp(year)}[a-z]?\\b`,
    "gi",
  );
  for (const match of foldedBody.matchAll(narrativeClauseRegex)) {
    const otherYears = match[0].match(/\b(?:19|20)\d{2}\b/g) ?? [];
    if (otherYears.every((found) => found === year)) {
      return true;
    }
  }

  return false;
}

function isReferenceCitedInText(
  reference: BibliographyReference,
  bodyText: string,
): boolean {
  const surname = extractFirstAuthorSurname(reference);
  const year = extractReferenceYear(reference);
  if (!surname || !year) return false;
  return isSurnameAndYearCitedInBody(surname, year, bodyText);
}

function isCitationEntryCitedInText(citation: string, bodyText: string): boolean {
  const yearMatch = citation.match(/\(\s*((?:19|20)\d{2})[a-z]?\s*\)/i);
  if (!yearMatch) return true;
  const beforeYear = citation.split(/\(\s*(?:19|20)\d{2}/)[0].trim();
  const firstSegment = beforeYear.split(/\s*&\s*|\s*,\s*(?=[A-Z]\.)/)[0].trim();
  const surname = extractSurnameFromAuthorString(firstSegment);
  if (!surname) return true;
  return isSurnameAndYearCitedInBody(surname, yearMatch[1], bodyText);
}

export async function sinkronkanDaftarPustaka(
  references: BibliographyReference[],
  options: BibliographySyncOptions = {},
): Promise<number> {
  assertOfficeAvailable();
  lastUndoSnapshot = null;
  const throwIfEmpty = options.throwIfEmpty ?? true;
  const allWithDoi = references
    .filter((reference) => normalizeDoi(reference.doi))
    .map((reference) => ({
      reference,
      doi: normalizeDoi(reference.doi),
      citation: formatReference(reference),
    }));
  if (!allWithDoi.length && throwIfEmpty) {
    throw new Error("Belum ada referensi artikel dengan DOI untuk disinkronkan.");
  }

  let addedCount = 0;
  let emptyReason = false;
  await Word.run(async (context) => {
    const body = context.document.body;
    const paragraphs = body.paragraphs;
    const tables = body.tables;
    paragraphs.load("items/text");
    tables.load("items");
    await context.sync();

    const tableRanges = tables.items.map((table) => {
      const range = table.getRange();
      range.load("text");
      return range;
    });
    if (tableRanges.length) {
      await context.sync();
    }

    const headingIndex = paragraphs.items.findIndex(
      (paragraph) => paragraph.text.trim().toLocaleUpperCase("id-ID") === "DAFTAR PUSTAKA",
    );
    let heading: Word.Paragraph | null = null;
    let sectionEnd = paragraphs.items.length;
    if (headingIndex >= 0) {
      heading = paragraphs.items[headingIndex];
      for (let index = headingIndex + 1; index < paragraphs.items.length; index += 1) {
        if (isNextMajorHeading(paragraphs.items[index].text)) {
          sectionEnd = index;
          break;
        }
      }
    }

    const bodyParagraphTexts: string[] = [];
    for (let index = 0; index < paragraphs.items.length; index += 1) {
      if (headingIndex >= 0 && index >= headingIndex && index < sectionEnd) {
        continue;
      }
      const text = paragraphs.items[index].text.trim();
      if (text) bodyParagraphTexts.push(text);
    }
    for (const tableRange of tableRanges) {
      const text = tableRange.text.trim();
      if (text) bodyParagraphTexts.push(text);
    }
    const bodyTextExcludingBibliography = bodyParagraphTexts.join("\n");

    const citedCandidates = allWithDoi.filter((candidate) =>
      isReferenceCitedInText(candidate.reference, bodyTextExcludingBibliography),
    );
    const uncitedDois = new Set(
      allWithDoi
        .filter((candidate) => !isReferenceCitedInText(candidate.reference, bodyTextExcludingBibliography))
        .map((candidate) => candidate.doi),
    );

    const existing =
      headingIndex >= 0
        ? paragraphs.items
            .slice(headingIndex + 1, sectionEnd)
            .map((paragraph) => paragraph.text.trim())
            .filter(Boolean)
        : [];
    const merged = new Map<string, string>();
    for (const citation of existing) {
      const doi = doiInText(citation);
      if (doi && uncitedDois.has(doi)) {
        continue;
      }
      if (doi && !isCitationEntryCitedInText(citation, bodyTextExcludingBibliography)) {
        continue;
      }
      const key = doi ?? normalizeText(citation).toLocaleLowerCase("id-ID");
      if (key && !merged.has(key)) merged.set(key, citation);
    }
    for (const candidate of citedCandidates) {
      if (!merged.has(candidate.doi)) {
        merged.set(candidate.doi, candidate.citation);
        addedCount += 1;
      }
    }

    if (!merged.size) {
      if (headingIndex >= 0) {
        for (let index = sectionEnd - 1; index > headingIndex; index -= 1) {
          paragraphs.items[index].delete();
        }
        await context.sync();
      }
      emptyReason = true;
      return;
    }

    const sortedCitations = [...merged.values()].sort((first, second) =>
      referenceSortKey(first).localeCompare(referenceSortKey(second), "id-ID"),
    );

    if (headingIndex >= 0 && heading) {
      const hasPrevBreak =
        headingIndex > 0 &&
        (paragraphs.items[headingIndex - 1].text.includes("\f") ||
          heading.text.includes("\f"));
      if (headingIndex > 0 && !hasPrevBreak) {
        heading.getRange().insertBreak(Word.BreakType.page, Word.InsertLocation.before);
        await context.sync();
      }
      applyBlockFormatting(heading, "DAFTAR PUSTAKA", "judul_bab");

      for (let index = sectionEnd - 1; index > headingIndex; index -= 1) {
        paragraphs.items[index].delete();
      }
      await context.sync();

      if (sectionEnd === paragraphs.items.length) {
        for (const citation of sortedCitations) {
          const refParagraph = body.insertParagraph(citation, Word.InsertLocation.end);
          applyBlockFormatting(refParagraph, citation, "daftar_pustaka");
        }
      } else {
        let anchor: Word.Paragraph = heading;
        for (const citation of sortedCitations) {
          const refParagraph = anchor.insertParagraph(citation, Word.InsertLocation.after);
          applyBlockFormatting(refParagraph, citation, "daftar_pustaka");
          anchor = refParagraph;
        }
      }
      await context.sync();
      return;
    }

    const documentHasContent = paragraphs.items.some((paragraph) => paragraph.text.trim().length > 0);
    const lastParagraph = paragraphs.items[paragraphs.items.length - 1];
    if (documentHasContent && !lastParagraph?.text.includes("\f")) {
      body.insertBreak(Word.BreakType.page, Word.InsertLocation.end);
      await context.sync();
    }
    const createdHeading = body.insertParagraph("DAFTAR PUSTAKA", Word.InsertLocation.end);
    applyBlockFormatting(createdHeading, "DAFTAR PUSTAKA", "judul_bab");
    await context.sync();

    for (const citation of sortedCitations) {
      const refParagraph = body.insertParagraph(citation, Word.InsertLocation.end);
      applyBlockFormatting(refParagraph, citation, "daftar_pustaka");
    }
    await context.sync();
  });

  if (emptyReason && throwIfEmpty) {
    throw new Error(
      "Belum ada referensi ber-DOI yang dikutip (nama belakang penulis pertama dan tahun) di dalam paragraf dokumen Word.",
    );
  }
  return addedCount;
}

export async function undoLastTyping(): Promise<void> {
  assertOfficeAvailable();
  if (!Office.context.requirements.isSetSupported("WordApiDesktop", "1.4")) {
    throw new Error(
      "Undo add-in memerlukan Microsoft Word desktop dengan WordApiDesktop 1.4.",
    );
  }
  if (!lastUndoSnapshot) {
    throw new Error("Tidak ada pengetikan add-in terakhir yang aman untuk dibatalkan.");
  }

  const snapshot = lastUndoSnapshot;
  await Word.run(async (context) => {
    const documentRange = context.document.body.getRange();
    documentRange.load("text");
    await context.sync();

    if (hashText(documentRange.text) !== snapshot.afterHash) {
      lastUndoSnapshot = null;
      throw new Error(
        "Dokumen berubah setelah pengetikan terakhir. Gunakan Undo bawaan Word agar perubahan lain tidak ikut dibatalkan.",
      );
    }

    let reverted = false;
    for (let step = 0; step < snapshot.maxUndoSteps; step += 1) {
      const undoResult = context.document.undo(1);
      await context.sync();
      if (!undoResult.value) {
        break;
      }
      const checkRange = context.document.body.getRange();
      checkRange.load("text");
      await context.sync();
      if (hashText(checkRange.text) === snapshot.beforeHash) {
        reverted = true;
        break;
      }
    }

    lastUndoSnapshot = null;
    if (!reverted) {
      throw new Error(
        "Sebagian aksi pengetikan dibatalkan. Periksa kembali riwayat Undo Word jika masih tersisa.",
      );
    }
  });
}
