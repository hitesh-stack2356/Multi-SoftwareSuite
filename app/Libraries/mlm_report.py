import base64
import io
import json
import sys
from xml.sax.saxutils import escape

from reportlab.lib import colors
from reportlab.lib.pagesizes import A4, landscape
from reportlab.lib.styles import ParagraphStyle
from reportlab.lib.utils import ImageReader
from reportlab.platypus import LongTable, Paragraph, SimpleDocTemplate, TableStyle


def main():
    report = json.load(sys.stdin)
    width, height = landscape(A4)
    output = io.BytesIO()
    doc = SimpleDocTemplate(output, pagesize=(width, height), leftMargin=30,
                            rightMargin=30, topMargin=86, bottomMargin=40)
    logo = ImageReader(io.BytesIO(base64.b64decode(report["logo"]))) if report["logo"] else None
    ink = colors.HexColor("#203652")
    body = ParagraphStyle("body", fontSize=9, leading=12, textColor=ink, splitLongWords=True)
    heading = ParagraphStyle("heading", parent=body, fontName="Helvetica-Bold", textColor=colors.white)

    def page_header(canvas, document):
        if logo:
            canvas.saveState()
            canvas.setFillAlpha(0.14)
            canvas.drawImage(logo, width / 2 - 110, height / 2 - 95, 220, 190,
                             preserveAspectRatio=True, mask="auto")
            canvas.restoreState()
        if report["watermark"]:
            canvas.saveState()
            canvas.translate(width / 2, height / 2)
            canvas.rotate(28)
            canvas.setFillColor(colors.HexColor("#c9d4e2"))
            canvas.setFillAlpha(0.38)
            canvas.setFont("Helvetica-Bold", 31)
            canvas.drawCentredString(0, 0, report["watermark"])
            canvas.restoreState()
        canvas.setFillColor(ink)
        title_x = 30
        if logo:
            canvas.drawImage(logo, 30, height - 68, 88, 48,
                             preserveAspectRatio=True, mask="auto")
            title_x = 130
        canvas.setFont("Helvetica-Bold", 15)
        canvas.drawString(title_x, height - 38, report["company"][:95])
        canvas.setFont("Helvetica", 11)
        canvas.drawString(title_x, height - 57, report["title"])
        canvas.drawRightString(width - 30, 22, f"Page {document.page}")

    def cell(value, style):
        return Paragraph(escape(str(value if value is not None else "")).replace("\n", "<br/>"), style)

    rows = [[cell(value, heading) for value in report["headings"]]]
    for row in report["rows"]:
        rows.append([cell(value, body) for value in row])
    if len(rows) == 1:
        rows.append([cell("No matching records.", body)] + [""] * (len(rows[0]) - 1))
    table = LongTable(rows, colWidths=[(width - 72) / len(rows[0])] * len(rows[0]), repeatRows=1, splitInRow=1)
    table.setStyle(TableStyle([
        ("BACKGROUND", (0, 0), (-1, 0), ink),
        ("LINEBELOW", (0, 1), (-1, -1), 0.35, colors.HexColor("#d8e2ec")),
        ("VALIGN", (0, 0), (-1, -1), "TOP"),
        ("TOPPADDING", (0, 0), (-1, -1), 7),
        ("BOTTOMPADDING", (0, 0), (-1, -1), 7),
    ]))
    doc.build([table], onFirstPage=page_header, onLaterPages=page_header)
    sys.stdout.buffer.write(output.getvalue())


if __name__ == "__main__":
    main()
