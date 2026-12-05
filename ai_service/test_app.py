import io

from fastapi.testclient import TestClient
from PIL import Image

from app import app

client = TestClient(app)


def _make_png_bytes() -> bytes:
    buf = io.BytesIO()
    Image.new("RGB", (64, 64), color=(255, 255, 255)).save(buf, format="PNG")
    return buf.getvalue()


def test_health():
    res = client.get("/health")
    assert res.status_code == 200
    assert res.json() == {"status": "ok"}


def test_recognize_known_product_high_confidence():
    res = client.post(
        "/recognize",
        files={"file": ("amul_butter_500g.png", _make_png_bytes(), "image/png")},
    )
    assert res.status_code == 200
    data = res.json()
    assert len(data) >= 1
    assert data[0]["product_name"] == "Amul Butter"
    assert data[0]["confidence"] >= 0.70
    assert data[0]["barcode"] == "8901262010016"


def test_recognize_unknown_product_low_confidence():
    res = client.post(
        "/recognize",
        files={"file": ("mystery_jar.png", _make_png_bytes(), "image/png")},
    )
    assert res.status_code == 200
    data = res.json()
    assert len(data) == 1
    assert data[0]["confidence"] < 0.70


def test_ocr_returns_dimensions_and_barcodes():
    res = client.post(
        "/ocr",
        files={"file": ("item_8901262010016.png", _make_png_bytes(), "image/png")},
    )
    assert res.status_code == 200
    data = res.json()
    assert data["width"] == 64
    assert data["height"] == 64
    assert "8901262010016" in data["barcodes"]


def test_invalid_image_returns_422():
    res = client.post(
        "/recognize",
        files={"file": ("bad.png", b"not-an-image", "image/png")},
    )
    assert res.status_code == 422
