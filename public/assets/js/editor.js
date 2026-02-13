/**
 * PrintStudio T-Shirt Editor Logic
 * Uses Fabric.js for canvas manipulation
 */

document.addEventListener('DOMContentLoaded', () => {
    const canvasElement = document.getElementById('tshirt-canvas');
    const printArea = document.querySelector('.print-area-container');
    const statusMessages = document.getElementById('status-messages');

    // Initialize Fabric Canvas
    // Canvas dimensions based on the print area container
    const canvas = new fabric.Canvas('tshirt-canvas', {
        width: printArea.clientWidth,
        height: printArea.clientHeight,
        preserveObjectStacking: true
    });

    // 1. Text Implementation
    document.getElementById('add-text').addEventListener('click', () => {
        const text = new fabric.IText('New Text', {
            left: 50,
            top: 50,
            fontFamily: 'Arial',
            fontSize: 24,
            fill: '#000000'
        });
        canvas.add(text);
        canvas.setActiveObject(text);
    });

    // 2. Image Upload Implementation
    const imageUpload = document.getElementById('image-upload');
    const uploadTrigger = document.getElementById('upload-trigger');

    uploadTrigger.addEventListener('click', () => imageUpload.click());

    imageUpload.addEventListener('change', (e) => {
        const file = e.target.files[0];
        if (!file) return;

        const reader = new FileReader();
        reader.onload = (f) => {
            const data = f.target.result;
            fabric.Image.fromURL(data, (img) => {
                // Scale image to fit within canvas if it's too large
                if (img.width > canvas.width || img.height > canvas.height) {
                    img.scaleToWidth(canvas.width * 0.8);
                }
                canvas.add(img);
                canvas.setActiveObject(img);
                checkResolution(img);
            });
        };
        reader.readAsDataURL(file);
    });

    // 3. UI Control Updates
    canvas.on('selection:created', updateControls);
    canvas.on('selection:updated', updateControls);
    canvas.on('selection:cleared', () => {
        document.getElementById('text-controls').style.display = 'none';
        document.getElementById('object-controls').style.display = 'none';
    });

    function updateControls() {
        const activeObject = canvas.getActiveObject();
        if (!activeObject) return;

        document.getElementById('object-controls').style.display = 'block';

        if (activeObject.type === 'i-text') {
            document.getElementById('text-controls').style.display = 'block';
            document.getElementById('text-input').value = activeObject.text;
            document.getElementById('font-family').value = activeObject.fontFamily;
            document.getElementById('text-color').value = activeObject.fill;
        } else {
            document.getElementById('text-controls').style.display = 'none';
        }

        if (activeObject.type === 'image') {
            checkResolution(activeObject);
        } else {
            clearStatus();
        }
    }

    // Text control listeners
    document.getElementById('text-input').addEventListener('input', (e) => {
        const activeObject = canvas.getActiveObject();
        if (activeObject && activeObject.type === 'i-text') {
            activeObject.set('text', e.target.value);
            canvas.renderAll();
        }
    });

    document.getElementById('font-family').addEventListener('change', (e) => {
        const activeObject = canvas.getActiveObject();
        if (activeObject && activeObject.type === 'i-text') {
            activeObject.set('fontFamily', e.target.value);
            canvas.renderAll();
        }
    });

    document.getElementById('text-color').addEventListener('input', (e) => {
        const activeObject = canvas.getActiveObject();
        if (activeObject && activeObject.type === 'i-text') {
            activeObject.set('fill', e.target.value);
            canvas.renderAll();
        }
    });

    // Object controls
    document.getElementById('remove-selected').addEventListener('click', () => {
        const activeObjects = canvas.getActiveObjects();
        canvas.discardActiveObject();
        canvas.remove(...activeObjects);
    });

    document.getElementById('bring-forward').addEventListener('click', () => {
        const activeObject = canvas.getActiveObject();
        if (activeObject) {
            canvas.bringForward(activeObject);
        }
    });

    document.getElementById('send-backwards').addEventListener('click', () => {
        const activeObject = canvas.getActiveObject();
        if (activeObject) {
            canvas.sendBackwards(activeObject);
        }
    });

    // 4. Resolution (DPI) Verification Logic
    // Assumption: 1 inch on print equals roughly 300 pixels on canvas for preview logic
    // We check if the original image has enough pixels for the target size.
    function checkResolution(img) {
        if (!img || img.type !== 'image') return;
        
        const originalWidth = img._element.naturalWidth;
        const currentWidthOnCanvas = img.getScaledWidth();
        
        // Print area size in real world (approx 25cm / 10 inches)
        // If 10 inches = canvas.width, then DPI = originalWidth / (currentWidthOnCanvas / canvas.width * 10)
        // Simplified: Warn if scaled up significantly
        const scaleFactor = img.scaleX;
        
        if (scaleFactor > 1.2) { // Example threshold
            showStatus('Warning: Image resolution might be too low for high-quality print.', 'warning');
        } else {
            showStatus('Resolution OK.', 'success');
        }
    }

    function showStatus(message, type) {
        statusMessages.innerHTML = `<p class="${type}">${message}</p>`;
    }

    function clearStatus() {
        statusMessages.innerHTML = '';
    }

    // 5. AI Integration Placeholder
    document.getElementById('generate-ai').addEventListener('click', () => {
        showStatus('AI Generation initiated... (API integration pending)', 'success');
        // This will later call a PHP endpoint that communicates with an AI API
        // and returns an image URL to be placed on the canvas.
        
        /* 
        fetch('api/generate-design.php')
            .then(res => res.json())
            .then(data => {
                fabric.Image.fromURL(data.url, (img) => {
                    canvas.add(img);
                    canvas.centerObject(img);
                });
            });
        */
    });

// 6. Save Design (Exports High-Res via Canvas multiplier)
    document.getElementById('save-design').addEventListener('click', () => {
        // High resolution export (e.g., 5x multiplier for 300 DPI equivalent)
        const dataURL = canvas.toDataURL({
            format: 'png',
            multiplier: 5, 
            quality: 1
        });

        const formData = new FormData();
        formData.append('design', dataURL);
        formData.append('product_type', 'tshirt');
        formData.append('model', 'Basic 129'); // Default for this simple editor
        formData.append('price', 12.50);
        formData.append('quantity', 1);

        fetch('save-design.php', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                const cartData = {
                    product_type: 'tshirt',
                    model: 'Basic 129',
                    price: 12.50,
                    quantity: 1,
                    design_file: data.file
                };
                
                if (typeof addToCartAJAX === 'function') {
                    addToCartAJAX(cartData).then(success => {
                        if (success) {
                            window.location.href = 'cart.php';
                        } else {
                            showStatus('Error adding to cart.', 'error');
                        }
                    });
                } else {
                    showStatus('Design saved successfully!', 'success');
                }
            } else {
                showStatus('Error saving design: ' + data.message, 'error');
            }
        })
        .catch(err => {
            showStatus('Server error occurred.', 'error');
        });
    });
});
