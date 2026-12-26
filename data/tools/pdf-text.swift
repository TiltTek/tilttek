// Writes the text of a PDF, page by page, as PDFKit reads it: `extract-basic-roleplaying.php` expects this layout.
//
//     swift data/tools/pdf-text.swift <file.pdf> > <file.txt>

import Foundation
import PDFKit

guard CommandLine.arguments.count == 2, let document = PDFDocument(url: URL(fileURLWithPath: CommandLine.arguments[1])) else {
    FileHandle.standardError.write(Data("Usage: swift data/tools/pdf-text.swift <file.pdf>\n".utf8))
    exit(1)
}

for index in 0..<document.pageCount {
    print("=== page", index + 1)
    print(document.page(at: index)?.string ?? "")
}
