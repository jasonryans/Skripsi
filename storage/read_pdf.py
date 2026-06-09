import pypdf

def search_pdf(path, query):
    reader = pypdf.PdfReader(path)
    matches = []
    for idx, page in enumerate(reader.pages):
        text = page.extract_text()
        if query.lower() in text.lower():
            matches.append((idx + 1, text))
    return matches

path = "/Users/padremacs/Documents/Skripsi/skripsi/SKRIPSI STEVEN.pdf"
matches = search_pdf(path, "BAB IV")
print(f"Found {len(matches)} pages with 'BAB IV'")
for page_num, text in matches:
    print(f"Page {page_num} starts with: {text[:200]}")
