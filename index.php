<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PhilID Autofill System</title>
    <style>
        :root {
            --brand-color: #0284c7;
            --brand-hover: #0369a1;
            --bg-canvas: #f8fafc;
            --bg-card: #ffffff;
            --text-dark: #0f172a;
            --text-muted: #64748b;
            --border-ui: #cbd5e1;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background-color: var(--bg-canvas);
            color: var(--text-dark);
            margin: 0;
            padding: 40px 20px;
            display: flex;
            justify-content: center;
        }

        .ocr-app-card {
            width: 100%;
            max-width: 650px;
            background: var(--bg-card);
            padding: 35px;
            border-radius: 16px;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.05);
        }

        h1 {
            margin: 0 0 8px 0;
            font-size: 24px;
            font-weight: 700;
            text-align: center;
            color: #0369a1;
        }

        .subtitle {
            text-align: center;
            color: var(--text-muted);
            margin: 0 0 30px 0;
            font-size: 14px;
        }

        .drop-zone {
            border: 2px dashed var(--border-ui);
            border-radius: 10px;
            padding: 40px 20px;
            text-align: center;
            cursor: pointer;
            background-color: #f8fafc;
            transition: all 0.2s ease-in-out;
        }

        .drop-zone.drag-over, .drop-zone:hover {
            border-color: var(--brand-color);
            background-color: #f0f9ff;
        }

        .drop-zone p {
            margin: 0;
            font-size: 15px;
            color: var(--text-muted);
            font-weight: 500;
        }

        #imageInput {
            display: none;
        }

        .preview-pane {
            margin-top: 25px;
            text-align: center;
            display: none;
        }

        #imgPreviewTarget {
            max-width: 100%;
            max-height: 250px;
            border-radius: 8px;
            border: 1px solid var(--border-ui);
        }

        .action-btn {
            display: block;
            width: 100%;
            background-color: var(--brand-color);
            color: #ffffff;
            border: none;
            padding: 14px;
            font-size: 16px;
            font-weight: 600;
            border-radius: 8px;
            margin-top: 25px;
            cursor: pointer;
            transition: background 0.15s ease;
        }

        .action-btn:hover {
            background-color: var(--brand-hover);
        }

        .action-btn:disabled {
            background-color: #94a3b8;
            cursor: not-allowed;
        }

        .loader-ui {
            display: none;
            text-align: center;
            margin-top: 20px;
            font-weight: 600;
            color: var(--brand-color);
            font-size: 14px;
        }

        .results-pane {
            margin-top: 30px;
            display: none;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            font-weight: 600;
            margin-bottom: 5px;
            font-size: 14px;
            color: var(--text-dark);
        }

        .input-field {
            width: 100%;
            padding: 12px;
            border: 1px solid var(--border-ui);
            border-radius: 8px;
            box-sizing: border-box;
            font-size: 15px;
            background-color: #ffffff;
            color: var(--text-dark);
        }

        .txt-output {
            height: 90px;
            font-family: monospace;
            font-size: 13px;
            background-color: #f8fafc;
            resize: vertical;
        }
    </style>
</head>
<body>

<div class="ocr-app-card">
    <h1>📄 PhilID Form Autofill</h1>
    <p class="subtitle">Upload a Philippine National ID to extract structured identity components.</p>
    
    <form id="ocrUploadForm">
        <div class="drop-zone" id="dropZoneContainer" onclick="document.getElementById('imageInput').click()">
            <p id="dropZoneLabel">Click or Drag & Drop National ID image here</p>
            <input type="file" id="imageInput" accept="image/*" required>
        </div>

        <div class="preview-pane" id="previewPaneContainer">
            <img id="imgPreviewTarget" src="" alt="National ID Preview">
        </div>

        <button type="submit" class="action-btn" id="processBtn">Scan ID Card</button>
    </form>

    <div class="loader-ui" id="spinnerUi">Running Philippine National ID pattern analysis...</div>

    <div class="results-pane" id="resultsPaneContainer">
        
        <div class="form-group">
            <label for="givenNamesField">Given Names</label>
            <input type="text" class="input-field" id="givenNamesField" placeholder="Extracted First Name / Given Names">
        </div>
        
        <div class="form-group">
            <label for="mNameField">M Name</label>
            <input type="text" class="input-field" id="mNameField" placeholder="Extracted Middle Name">
        </div>

        <div class="form-group">
            <label for="lNameField">L Name</label>
            <input type="text" class="input-field" id="lNameField" placeholder="Extracted Last Name">
        </div>

        <div class="form-group">
            <label for="outputTerminalField">📝 Raw Parsed Text Block</label>
            <textarea class="input-field txt-output" id="outputTerminalField" readonly></textarea>
        </div>
    </div>
</div>

<script>
    const imageInput = document.getElementById('imageInput');
    const dropZone = document.getElementById('dropZoneContainer');
    const dropZoneLabel = document.getElementById('dropZoneLabel');
    const previewPane = document.getElementById('previewPaneContainer');
    const imgPreview = document.getElementById('imgPreviewTarget');
    const uploadForm = document.getElementById('ocrUploadForm');
    const processBtn = document.getElementById('processBtn');
    const spinner = document.getElementById('spinnerUi');
    const resultsPane = document.getElementById('resultsPaneContainer');
    
    // Explicit requested target fields
    const givenNamesField = document.getElementById('givenNamesField');
    const mNameField = document.getElementById('mNameField');
    const lNameField = document.getElementById('lNameField');
    const outputField = document.getElementById('outputTerminalField');

    const TARGET_API = "http://127.0.0.1:8000/ocr";

    // File Input UI triggers
    ['dragenter', 'dragover'].forEach(n => dropZone.addEventListener(n, (e) => { e.preventDefault(); dropZone.classList.add('drag-over'); }));
    ['dragleave', 'drop'].forEach(n => dropZone.addEventListener(n, (e) => { e.preventDefault(); dropZone.classList.remove('drag-over'); }));
    dropZone.addEventListener('drop', (e) => {
        const files = e.dataTransfer.files;
        if(files.length) { imageInput.files = files; renderFilePreview(files[0]); }
    });
    imageInput.addEventListener('change', function() {
        if(this.files.length) renderFilePreview(this.files[0]);
    });

    function renderFilePreview(file) {
        dropZoneLabel.innerText = `Selected: ${file.name}`;
        const reader = new FileReader();
        reader.onload = (e) => { imgPreview.src = e.target.result; previewPane.style.display = 'block'; };
        reader.readAsDataURL(file);
    }

    // Extraction processing engine
    uploadForm.addEventListener('submit', async function(e) {
        e.preventDefault();
        const file = imageInput.files[0];
        if(!file) return;

        const dataPayload = new FormData();
        dataPayload.append('file', file);

        spinner.style.display = 'block';
        processBtn.disabled = true;
        resultsPane.style.display = 'none';
        
        // Reset old data fields
        givenNamesField.value = '';
        mNameField.value = '';
        lNameField.value = '';

        try {
            const res = await fetch(TARGET_API, { method: 'POST', body: dataPayload });
            const data = res.ok ? await res.json() : null;

            if (data && data.success) {
                const lines = data.raw_lines || [];
                outputField.value = data.extracted_text;

                // 🧠 National ID Smart Extraction Parser Logic
                for (let i = 0; i < lines.length; i++) {
                    let currentLine = lines[i].trim();

                    // Check for Last Name (Apelyido)
                    if (/Apelyido\/Last\s*Name/i.test(currentLine) && i + 1 < lines.length) {
                        lNameField.value = lines[i + 1].trim();
                    }
                    
                    // Check for Given Names (Pangalan)
                    if (/Pangalan\/Given\s*Names/i.test(currentLine) && i + 1 < lines.length) {
                        givenNamesField.value = lines[i + 1].trim();
                    }
                    
                    // Check for Middle Name (Gitnang Apelyido)
                    if (/Gitnang\s*Apelyido\/\s*Middle\s*Name/i.test(currentLine) && i + 1 < lines.length) {
                        mNameField.value = lines[i + 1].trim();
                    }
                }

                resultsPane.style.display = 'block';
            } else {
                alert("OCR Server failed to read document format layout.");
            }
        } catch (err) {
            alert("Connection error. Is your main.py FastAPI server active on port 8000?");
        } finally {
            spinner.style.display = 'none';
            processBtn.disabled = false;
        }
    });
</script>
</body>
</html>
