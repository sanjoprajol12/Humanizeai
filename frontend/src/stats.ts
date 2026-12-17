export function stats(text: string) {
  const clean = text.trim();
  return {
    words: clean ? clean.split(/\s+/u).length : 0,
    characters: Array.from(text).length,
    paragraphs: clean ? clean.split(/\n\s*\n/).length : 0,
    sentences: clean.split(/[.!?。！？]+/).filter((s) => s.trim()).length,
  };
}
