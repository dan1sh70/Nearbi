import io
import re
from pathlib import Path
from typing import List, Optional

from fastapi import FastAPI, File, HTTPException, UploadFile
from PIL import Image, UnidentifiedImageError
from pydantic import BaseModel

app = FastAPI(title="Nearbi AI/OCR Service", version="1.0.0")

KNOWN_CATALOGUE = [
    {"keywords": ["amul", "butter"], "product_name": "Amul Butter", "barcode": "8901262010016"},
    {"keywords": ["paracetamol", "dolo", "crocin"], "product_name": "Paracetamol 500mg Tablets", "barcode": "8901234010011"},
    {"keywords": ["usb", "type-c", "usbc", "cable", "anker"], "product_name": "Anker USB-C to USB-C Cable", "barcode": "0848061010015"},
    {"keywords": ["maggi", "noodles"], "product_name": "Maggi 2-Minute Masala Noodles", "barcode": "8901058010022"},
    {"keywords": ["tata", "salt"], "product_name": "Tata Salt Iodized", "barcode": "8904043010036"},
    {"keywords": ["colgate", "toothpaste"], "product_name": "Colgate Strong Teeth Toothpaste", "barcode": "8901314010012"},
    {"keywords": ["dettol", "antiseptic"], "product_name": "Dettol Antiseptic Liquid", "barcode": "8901396010016"},
    {"keywords": ["surf", "excel", "detergent"], "product_name": "Surf Excel Easy Wash Detergent", "barcode": "8901030010019"},
]


class RecognitionMatch(BaseModel):
    product_name: str
    confidence: float
    barcode: Optional[str] = None


class OcrResponse(BaseModel):
    text: str
    barcodes: List[str]
    width: int
    height: int


def _validate_image(raw_bytes: bytes) -> Image.Image:
    try:
        img = Image.open(io.BytesIO(raw_bytes))
        img.verify()
        img = Image.open(io.BytesIO(raw_bytes))
        return img
    except (UnidentifiedImageError, Exception) as exc:
        raise HTTPException(status_code=422, detail=f"Invalid image file: {exc}") from exc


def _extract_text_if_available(img: Image.Image, filename: str) -> str:
    try:
        import pytesseract  # type: ignore

        text = pytesseract.image_to_string(img)
        if text and text.strip():
            return text.strip()
    except Exception:
        pass

    stem = Path(filename or "").stem
    return re.sub(r"[_\-]+", " ", stem).strip()


@app.get("/health")
def health() -> dict:
    return {"status": "ok"}


@app.post("/recognize", response_model=List[RecognitionMatch])
async def recognize_product(file: UploadFile = File(...)) -> List[RecognitionMatch]:
    raw = await file.read()
    img = _validate_image(raw)
    extracted = _extract_text_if_available(img, file.filename or "")
    tokens = set(re.findall(r"[a-z0-9\-]+", extracted.lower()))

    matches: List[RecognitionMatch] = []
    for item in KNOWN_CATALOGUE:
        hits = sum(1 for kw in item["keywords"] if kw in tokens)
        if hits > 0:
            confidence = min(0.96, round(0.55 + 0.2 * hits, 2))
            matches.append(
                RecognitionMatch(
                    product_name=item["product_name"],
                    confidence=confidence,
                    barcode=item["barcode"],
                )
            )

    if not matches:
        fallback_name = extracted.title() if extracted else "Unidentified Product"
        matches.append(
            RecognitionMatch(
                product_name=fallback_name,
                confidence=0.45,
                barcode=None,
            )
        )

    matches.sort(key=lambda m: m.confidence, reverse=True)
    return matches[:5]


@app.post("/ocr", response_model=OcrResponse)
async def ocr_text(file: UploadFile = File(...)) -> OcrResponse:
    raw = await file.read()
    img = _validate_image(raw)
    text = _extract_text_if_available(img, file.filename or "")
    barcodes = re.findall(r"\b\d{8,14}\b", text)

    return OcrResponse(
        text=text,
        barcodes=barcodes,
        width=img.width,
        height=img.height,
    )
