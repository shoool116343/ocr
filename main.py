import io
import os
import numpy as np
from fastapi import FastAPI, File, UploadFile, HTTPException
from fastapi.responses import JSONResponse
from fastapi.middleware.cors import CORSMiddleware
from PIL import Image
import easyocr

app = FastAPI(title="Vercel Serverless OCR Backend")

app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"],
    allow_credentials=True,
    allow_methods=["*"],
    allow_headers=["*"],
)

# Set the model storage directory to /tmp because it's the only writable directory on Vercel serverless
os.environ["EASYOCR_MODULE_PATH"] = "/tmp/.EasyOCR"

# Initialize reader globally. 
# Note: In serverless, the first request will take longer (cold start) as it downloads the model weights to /tmp.
print("--> Initializing EasyOCR Engine...")
reader = easyocr.Reader(['en'], gpu=False, download_enabled=True)

@app.get("/")
def read_root():
    return {"status": "Online", "message": "PhilID OCR Engine running on Vercel Serverless"}

@app.post("/ocr")
async def extract_text(file: UploadFile = File(...)):
    if not file.content_type.startswith("image/"):
        raise HTTPException(status_code=400, detail="Provided file must be an image type.")

    try:
        contents = await file.read()
        image = Image.open(io.BytesIO(contents))
        image_np = np.array(image)

        # Run OCR
        raw_results = reader.readtext(image_np, detail=0)
        combined_text = " ".join(raw_results).strip()

        return JSONResponse(
            status_code=200,
            content={
                "success": True,
                "extracted_text": combined_text,
                "raw_lines": raw_results
            }
        )
    except Exception as e:
        return JSONResponse(status_code=500, content={"success": False, "error": str(e)})