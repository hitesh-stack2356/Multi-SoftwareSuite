import base64
import base64
import io
import json
import sys

from reportlab.graphics import renderPDF
from reportlab.graphics.barcode.qr import QrCodeWidget
from reportlab.graphics.shapes import Drawing

from reportlab.lib.colors import HexColor
from reportlab.lib.pagesizes import A4, landscape
from reportlab.lib.utils import ImageReader
from reportlab.pdfgen.canvas import Canvas


def main():
    certificate = json.load(sys.stdin)
    theme = certificate.get("theme", "classic")
    background_bytes = base64.b64decode(certificate["background"]) if certificate.get("background") else None
    if background_bytes:
        background_image = ImageReader(io.BytesIO(background_bytes))
        source_width, source_height = background_image.getSize()
        width, height = A4 if source_height > source_width else landscape(A4)
    else:
        width, height = A4 if theme == "portrait" else landscape(A4)
    output = io.BytesIO()
    page = Canvas(output, pagesize=(width, height))
    internship = certificate.get("certificate_type") == "internship"
    title = "Internship Certificate" if internship else ("Certificate of Excellence" if theme in {"excellence_navy", "eton_sample"} else "Certificate of Completion")
    page.setTitle(title.upper())
    palette = {
        "classic": ("#172747", "#aa7932", "#fffdf7"),
        "wave": ("#15366a", "#aa7329", "#ffffff"),
        "portrait": ("#243f38", "#8b6a39", "#f9f6ed"),
        "academy": ("#163864", "#3175b3", "#f9fcff"),
        "emerald": ("#154d3b", "#b58a36", "#f9fcf7"),
        "minimal": ("#292d3a", "#a04d32", "#fffaf6"),
        "award_medal": ("#815b12", "#c89b32", "#fffdf7"),
        "iso_9001": ("#283550", "#d1aa4c", "#fffdf7"),
        "navy_achievement": ("#15366a", "#aa7329", "#ffffff"),
        "sports_award": ("#172747", "#b38b39", "#fffdf7"),
        "employee_award": ("#542b36", "#a94b3e", "#fffaf5"),
        "excellence_navy": ("#203854", "#edb72f", "#ffffff"),
        "eton_sample": ("#203854", "#edb72f", "#ffffff"),
    }
    navy, gold, paper = map(HexColor, palette.get(theme, palette["classic"]))
    page.setFillColor(paper)
    page.rect(0, 0, width, height, stroke=0, fill=1)
    canva_background = background_bytes is not None
    logo_position = certificate.get("logo_position", "center")
    if canva_background:
        background = ImageReader(io.BytesIO(background_bytes))
        page.drawImage(background, 0, 0, width, height, preserveAspectRatio=False, mask="auto")
    elif theme in {"excellence_navy", "eton_sample"}:
        # Navy and gold corner bands inspired by the selected sample certificate.
        page.setFillColor(gold)
        for points in (
            ((0, height), (150, height), (0, height - 38)),
            ((width, height), (width - 205, height), (width, height - 195)),
            ((0, 0), (190, 0), (0, 168)),
        ):
            shape = page.beginPath()
            shape.moveTo(*points[0])
            shape.lineTo(*points[1])
            shape.lineTo(*points[2])
            shape.close()
            page.drawPath(shape, fill=1, stroke=0)
        page.setFillColor(navy)
        for points in (
            ((0, height), (110, height), (0, height - 30)),
            ((width, height), (width - 170, height), (width, height - 160)),
            ((0, 0), (150, 0), (0, 130)),
            ((width, 0), (width - 145, 0), (width, 132)),
        ):
            shape = page.beginPath()
            shape.moveTo(*points[0])
            shape.lineTo(*points[1])
            shape.lineTo(*points[2])
            shape.close()
            page.drawPath(shape, fill=1, stroke=0)
        page.setStrokeColor(gold)
        page.setLineWidth(1.2)
        page.rect(34, 32, width - 68, height - 64, fill=0, stroke=1)
    elif theme == "academy":
        page.setFillColor(navy)
        page.rect(0, height - 19, width, 19, fill=1, stroke=0)
        page.setFillColor(gold)
        page.rect(0, 0, width, 10, fill=1, stroke=0)
        page.setStrokeColor(gold)
        page.setLineWidth(2)
        page.rect(25, 27, width - 50, height - 55, fill=0, stroke=1)
    elif theme == "emerald":
        page.setFillColor(navy)
        page.rect(0, 0, 25, height, fill=1, stroke=0)
        page.rect(width - 25, 0, 25, height, fill=1, stroke=0)
        page.setStrokeColor(gold)
        page.setLineWidth(1.5)
        page.roundRect(40, 30, width - 80, height - 60, 15, fill=0, stroke=1)
    elif theme == "minimal":
        page.setStrokeColor(gold)
        page.setLineWidth(2)
        page.line(35, height - 32, width - 35, height - 32)
        page.line(35, 32, width - 35, 32)
    elif theme == "wave":
        for x, y, rotation in ((0, height, 0), (width, 0, 180)):
            page.saveState()
            page.translate(x, y)
            page.rotate(rotation)
            for color, reach, depth in ((gold, 380, 99), (navy, 356, 83)):
                wave = page.beginPath()
                wave.moveTo(0, 0)
                wave.lineTo(reach, 0)
                wave.curveTo(reach * .55, -42, reach * .21, -12, 0, -depth)
                wave.close()
                page.setFillColor(color)
                page.drawPath(wave, fill=1, stroke=0)
            page.restoreState()
    else:
        page.setStrokeColor(navy)
        page.setLineWidth(3)
        page.rect(24, 24, width - 48, height - 48, stroke=1, fill=0)
        page.setStrokeColor(gold)
        page.setLineWidth(1)
        page.rect(33, 33, width - 66, height - 66, stroke=1, fill=0)

    def from_top(offset):
        return height * (1 - offset / landscape(A4)[1])

    def centered(text, y, size, font="Helvetica", limit=680, uppercase=True):
        if uppercase:
            text = text.upper()
        limit = min(limit, width - 125)
        while size > 7 and page.stringWidth(text, font, size) > limit:
            size -= 1
        while text and page.stringWidth(text, font, size) > limit:
            text = text[:-1]
        page.setFont(font, size)
        page.drawCentredString(width / 2, y, text)

    layout = certificate.get("artwork_layout") or {}

    def draw_artwork(key, encoded, default_position, default_size, offset=0):
        if not encoded:
            return
        settings = layout.get(key) or {}
        position = settings.get("position", default_position)
        size = settings.get("size", default_size)
        if position not in {"top_left", "top_center", "top_right", "middle_left", "middle_right",
                            "bottom_left", "bottom_center", "bottom_right"}:
            position = default_position
        try:
            size = max(4, min(24, int(size)))
        except (TypeError, ValueError):
            size = default_size
        artwork = ImageReader(io.BytesIO(base64.b64decode(encoded)))
        image_width, image_height = artwork.getSize()
        box_width = width * size / 100
        box_height = min(box_width * image_height / max(1, image_width), height * .16)
        vertical, horizontal = position.split("_")
        margin = 38
        if horizontal == "left":
            x = margin + offset * (box_width + 8)
        elif horizontal == "right":
            x = width - margin - box_width - offset * (box_width + 8)
        else:
            x = (width - box_width) / 2 + offset * (box_width + 8)
        if vertical == "top":
            y = height - margin - box_height
        elif vertical == "middle":
            y = (height - box_height) / 2
        else:
            y = margin
        page.drawImage(artwork, x, y, box_width, box_height,
                       preserveAspectRatio=True, anchor="c", mask="auto")

    # Company defaults and certificate uploads are a single combined artwork layer.
    if theme != "eton_sample":
        draw_artwork("logo", certificate.get("logo"), "top_center", 16)
    draw_artwork("msme_logo", certificate.get("msme_logo"), "top_left", 9)
    draw_artwork("iso_badge", certificate.get("iso_badge"), "top_right", 9)
    draw_artwork("achievement_logo", certificate.get("achievement_logo"), "bottom_center", 9)
    draw_artwork("school_stamp", certificate.get("school_stamp"), "bottom_left", 10)
    draw_artwork("director_signature", certificate.get("director_signature"), "bottom_left", 14)
    draw_artwork("teacher_signature", certificate.get("teacher_signature"), "bottom_right", 14)
    for index, seal in enumerate(certificate.get("seals", [])):
        draw_artwork("seal", seal, "bottom_left", 9, index)
    for index, stamp in enumerate(certificate.get("stamps", [])):
        draw_artwork("stamp", stamp, "bottom_right", 9, index)
    if certificate.get("student_photo"):
        photo = ImageReader(io.BytesIO(base64.b64decode(certificate["student_photo"])))
        photo_x = 116 if theme == "eton_sample" else (118 if canva_background else (width - 142 if logo_position == "left" else 62))
        photo_y = height - 166 if canva_background else from_top(140)
        page.drawImage(photo, photo_x, photo_y, 82, 96,
                       preserveAspectRatio=True, mask="auto")
    if canva_background:
        # Background artwork ke saath bhi sirf admission se aayi student details print hoti hain.
        page.setFillColor(HexColor("#111111"))
        centered("This certificate is proudly awarded to", height - 192, 13, uppercase=False)
        centered(certificate["student"], height - 222, 34, "Times-Bold", uppercase=False)
        centered(f"Enrollment No. : {certificate['admission']}", height - 247, 11, uppercase=False)
        duration = certificate["duration"]
        program = "internship program" if internship else "training program"
        centered(f"In recognition of successfully completing {duration} month(s) {program} in", height - 280, 12, "Helvetica-Oblique", uppercase=False)
        centered(certificate["course"], height - 310, 18, "Helvetica-Bold", uppercase=False)
        centered(f"from {certificate['start']} to {certificate['end']},", height - 337, 12, uppercase=False)
        grade = (certificate.get("assessment_grade") or "").strip()
        if grade:
            centered(f'has passed the assessment with "{grade}" Grade.', height - 362, 12, uppercase=False)
        page.showPage()
        page.save()
        sys.stdout.buffer.write(output.getvalue())
        return
    if theme == "eton_sample":
        page.setFillColor(navy)
        centered(certificate["company"], height - 60, 24, "Times-Bold", uppercase=False)
        registration = (certificate.get("registration_line") or "").strip()
        if registration:
            centered(registration, height - 78, 8, "Times-Italic", uppercase=False)
        school_number = (certificate.get("school_number") or "").strip()
        if school_number:
            centered(f"School / Institute No. : {school_number}", height - 94, 9, uppercase=False)
        page.setFillColor(gold)
        centered("CERTIFICATE", height - 112, 31, "Times-Bold")
        page.setFillColor(navy)
        centered("OF EXCELLENCE", height - 137, 17, "Times-Bold")
        centered("This certificate is proudly awarded to", height - 158, 12, uppercase=False)
        centered(certificate["student"], height - 192, 34, "Times-Bold", uppercase=False)
        page.setStrokeColor(gold)
        page.setLineWidth(1)
        page.line(width / 2 - 130, height - 200, width / 2 + 130, height - 200)
        centered(f"Enrollment No. : {certificate['admission']}", height - 220, 10, uppercase=False)
        duration = certificate["duration"]
        centered(f"In recognition of successfully completing {duration} month(s) training program in", height - 246, 11, "Helvetica-Oblique", uppercase=False)
        centered(certificate["course"], height - 270, 17, "Helvetica-Bold", uppercase=False)
        subject = (certificate.get("subject") or "").strip()
        if subject and subject.casefold() != certificate["course"].strip().casefold():
            centered(f"Subject: {subject}", height - 285, 9, uppercase=False)
        centered(f"from {certificate['start']} to {certificate['end']},", height - 294, 11, uppercase=False)
        grade = (certificate.get("assessment_grade") or "").strip()
        if grade:
            centered(f'has passed the assessment with "{grade}" Grade.', height - 317, 11, uppercase=False)
        verification_url = (certificate.get("verification_url") or "").strip()
        if verification_url:
            try:
                qr = QrCodeWidget(verification_url)
                bounds = qr.getBounds()
                side = 48
                drawing = Drawing(side, side, transform=[side / max(1, bounds[2] - bounds[0]), 0, 0,
                                                         side / max(1, bounds[3] - bounds[1]), 0, 0])
                drawing.add(qr)
                renderPDF.draw(drawing, page, 42, height - 280)
            except Exception:
                pass
        page.showPage()
        page.save()
        sys.stdout.buffer.write(output.getvalue())
        return
    page.setFillColor(navy)
    if not certificate.get("logo"):
        centered(certificate["company"], from_top(149), 21, "Helvetica-Bold")
    page.setFillColor(gold)
    centered(title, from_top(199), 33, "Times-Bold")
    page.setFillColor(navy)
    centered("This certificate is proudly awarded to", from_top(234), 14, uppercase=False)
    centered(certificate["student"], from_top(294), 40, "Times-Bold")
    page.setStrokeColor(gold)
    page.line(width / 2 - 180, from_top(308), width / 2 + 180, from_top(308))
    centered(f"Admission number: {certificate['admission']}", from_top(327), 11)
    duration = certificate["duration"]
    program = "internship program" if internship else "training program"
    centered(f"In recognition of successfully completing {duration} month(s) {program} in",
             from_top(353), 13, "Helvetica-Oblique", uppercase=False)
    centered(certificate["course"], from_top(384), 23, "Helvetica-Bold", uppercase=False)
    centered(f"from {certificate['start']} to {certificate['end']}.", from_top(410), 13, uppercase=False)
    grade = (certificate.get("assessment_grade") or "").strip()
    if grade:
        centered(f'has passed the assessment with "{grade}" Grade.', from_top(435), 12, uppercase=False)
    page.showPage()
    page.save()
    sys.stdout.buffer.write(output.getvalue())


if __name__ == "__main__":
    main()
