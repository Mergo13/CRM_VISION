<?php 
require_once __DIR__ . '/../config/database.php';
$db = get_db_connection();

$product_type = isset($_GET['type']) ? $_GET['type'] : 'default';
$product_name = ucfirst($product_type);

// Fetch stamp models if type is stempel
$stamp_models = [];
$tshirt_models = [];

if ($product_type == 'stempel') {
    $fallback_models = [
        ['id' => 1, 'name' => 'modico 2', 'dimensions' => '37 x 11 mm'],
        ['id' => 2, 'name' => 'modico 3', 'dimensions' => '49 x 15 mm'],
        ['id' => 3, 'name' => 'modico 4', 'dimensions' => '57 x 20 mm'],
        ['id' => 4, 'name' => 'modico 5', 'dimensions' => '63 x 24 mm']
    ];
    if ($db) {
        try {
            $stmt = $db->query("SELECT * FROM stamp_models");
            $stamp_models = $stmt->fetchAll();
        } catch (PDOException $e) {
            $stamp_models = $fallback_models;
        }
    } else {
        $stamp_models = $fallback_models;
    }
} elseif ($product_type == 'tshirt') {
    $fallback_tshirt_models = [
        ['id' => 1, 'name' => 'Basic 129', 'description' => 'Classic T-shirt', 'image_front_url' => 'assets/images/tshirt.jpg', 'image_back_url' => 'assets/images/tshirt.jpg'],
        ['id' => 2, 'name' => 'VIPER 143', 'description' => 'Men’s T-shirt', 'image_front_url' => 'assets/images/tshirt.jpg', 'image_back_url' => 'assets/images/tshirt.jpg'],
        ['id' => 3, 'name' => 'HEAVY NEW 137', 'description' => 'Unisex T-shirt', 'image_front_url' => 'assets/images/tshirt.jpg', 'image_back_url' => 'assets/images/tshirt.jpg']
    ];
    if ($db) {
        try {
            $stmt = $db->query("SELECT * FROM tshirt_models");
            $tshirt_models = $stmt->fetchAll();
        } catch (PDOException $e) {
            $tshirt_models = $fallback_tshirt_models;
        }
    } else {
        $tshirt_models = $fallback_tshirt_models;
    }
}

include __DIR__ . '/../includes/header.php'; 

// Ensure $rel_path is defined
if (!isset($rel_path)) {
    $rel_path = '';
}
?>
<link rel="stylesheet" href="<?php echo $rel_path; ?>assets/css/editor.css">

<section class="personalization container-fluid px-4">
    <div class="row">
        <div class="col-lg-8">
            <div class="editor-container shadow-sm border rounded">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h3 class="h5 mb-0"><?php echo $product_name; ?> Design Editor</h3>
                    <div class="view-toggle-group">
                        <div class="btn-group" role="group">
                            <button type="button" class="btn btn-outline-dark active" id="btn-front" onclick="setSide('front')">Vorderseite</button>
                            <?php if ($product_type == 'tshirt'): ?>
                            <button type="button" class="btn btn-outline-dark" id="btn-back" onclick="setSide('back')">Rückseite</button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="canvas-wrapper text-center">
                    <div id="loading-design" class="loading-overlay" style="display:none;">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                    </div>
                    <canvas id="main-canvas"></canvas>
                </div>
                
                <div class="d-flex justify-content-center gap-2 mt-3">
                    <button class="btn btn-sm btn-outline-secondary" onclick="deleteActiveObject()"><i class="bi bi-trash"></i> Löschen</button>
                    <button class="btn btn-sm btn-outline-secondary" onclick="clearCanvas()"><i class="bi bi-x-circle"></i> Neu anfangen</button>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="controls-panel shadow-sm border rounded">
                <ul class="nav nav-pills nav-justified mb-4" id="pills-tab" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="tab-text" data-bs-toggle="pill" data-bs-target="#panel-text" type="button">Text</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="tab-image" data-bs-toggle="pill" data-bs-target="#panel-image" type="button">Logo/Bild</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="tab-ai" data-bs-toggle="pill" data-bs-target="#panel-ai" type="button">KI-Designer</button>
                    </li>
                </ul>

                <div class="tab-content">
                    <!-- Text Panel -->
                    <div class="tab-pane fade show active" id="panel-text">
                        <div class="mb-3">
                            <label class="form-label">Wunschtext</label>
                            <input type="text" id="text-input" class="form-control" placeholder="Dein Text hier...">
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label">Schriftart</label>
                                <select id="font-family-select" class="form-select" onchange="updateSelectedText('fontFamily', this.value)">
                                    <option value="Roboto">Roboto</option>
                                    <option value="Playfair Display">Playfair Display</option>
                                    <option value="Montserrat">Montserrat</option>
                                    <option value="Open Sans">Open Sans</option>
                                    <option value="Lato">Lato</option>
                                    <option value="Courier New">Courier New</option>
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="form-label">Farbe</label>
                                <input type="color" id="text-color-picker" class="form-control form-control-color w-100" value="#000000" onchange="updateSelectedText('fill', this.value)">
                            </div>
                        </div>
                        <button class="btn btn-primary w-100" onclick="addText()">Text hinzufügen</button>
                    </div>

                    <!-- Image Panel -->
                    <div class="tab-pane fade" id="panel-image">
                        <div class="mb-3 text-center">
                            <label for="image-upload" class="form-label d-block">Bild hochladen (SVG, PNG, JPG)</label>
                            <div class="upload-area p-4 border border-dashed rounded mb-2">
                                <i class="bi bi-cloud-arrow-up fs-2"></i>
                                <input type="file" id="image-upload" class="form-control mt-2" accept="image/*" onchange="uploadImage(event)">
                            </div>
                            <small class="text-muted">Max. 5MB, Transparente PNG/SVG bevorzugt</small>
                        </div>
                    </div>

                    <!-- AI Panel -->
                    <div class="tab-pane fade" id="panel-ai">
                        <div id="ai-prompt-container">
                            <h6><i class="bi bi-stars text-primary"></i> Stable Diffusion Designer</h6>
                            <p class="small text-muted">Beschreibe dein Wunschmotiv und die KI erstellt es für dich.</p>
                            <div class="mb-3">
                                <textarea id="ai-prompt" class="form-control" rows="3" placeholder="Ein bunter Astronaut im Retro-Look..."></textarea>
                            </div>
                            <button id="btn-generate-ai" class="btn btn-dark w-100" onclick="generateAIImage()">
                                <i class="bi bi-cpu"></i> Design generieren
                            </button>
                        </div>
                    </div>
                </div>

                <hr class="my-4">

                <div class="product-info mb-4">
                    <h6>Produkt Details</h6>
                    <div class="mb-3">
                        <label class="form-label small">Modell wählen:</label>
                        <select id="model-select" class="form-select form-select-sm" onchange="updateBaseImage()">
                            <?php if ($product_type == 'stempel'): ?>
                                <?php foreach ($stamp_models as $model): ?>
                                <option value="<?php echo htmlspecialchars($model['name']); ?>" data-image="assets/images/stempel.jpg" data-dims="<?php echo htmlspecialchars($model['dimensions']); ?>">
                                    <?php echo htmlspecialchars($model['name']); ?> (<?php echo htmlspecialchars($model['dimensions']); ?>)
                                </option>
                                <?php endforeach; ?>
                            <?php elseif ($product_type == 'tshirt'): ?>
                                <?php foreach ($tshirt_models as $model): ?>
                                <option value="<?php echo htmlspecialchars($model['name']); ?>" data-front="<?php echo htmlspecialchars($model['image_front_url']); ?>" data-back="<?php echo htmlspecialchars($model['image_back_url']); ?>">
                                    <?php echo htmlspecialchars($model['name']); ?>
                                </option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                    </div>

                    <?php if ($product_type == 'tshirt'): ?>
                    <div class="mb-3">
                        <label class="form-label small">Farbe & Größe:</label>
                        <div class="d-flex gap-2">
                            <select id="order-size" class="form-select form-select-sm w-50">
                                <option value="S">S</option>
                                <option value="M" selected>M</option>
                                <option value="L">L</option>
                                <option value="XL">XL</option>
                            </select>
                            <select id="order-color" class="form-select form-select-sm w-50" onchange="simulateProductColor(this.value)">
                                <option value="white">Weiß</option>
                                <option value="black">Schwarz</option>
                                <option value="navy">Navy Blue</option>
                                <option value="red">Rot</option>
                            </select>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <div class="mb-3">
                        <label class="form-label small">Anzahl:</label>
                        <input type="number" id="order-quantity" class="form-control form-control-sm" value="1" min="1">
                    </div>
                </div>

                <button class="btn btn-success btn-lg w-100" onclick="addToCart()">
                    <i class="bi bi-cart-plus"></i> In den Warenkorb
                </button>
                <a href="shop.php" class="btn btn-link btn-sm w-100 text-secondary mt-2">Zurück zum Shop</a>
            </div>
        </div>
    </div>
</section>

<script>
    let canvas;
    let canvasSide = 'front';
    let productType = '<?php echo $product_type; ?>';
    let designs = {
        front: null,
        back: null
    };

    function initCanvas() {
        const wrapper = document.querySelector('.canvas-wrapper');
        const width = 500;
        const height = 500;

        canvas = new fabric.Canvas('main-canvas', {
            width: width,
            height: height,
            preserveObjectStacking: true
        });

        // Background / Product Overlay
        updateBaseImage();
        
        fabric.Object.prototype.transparentCorners = false;
        fabric.Object.prototype.cornerColor = '#007bff';
        fabric.Object.prototype.cornerStyle = 'circle';
    }

    function updateBaseImage() {
        const select = document.getElementById('model-select');
        const option = select.options[select.selectedIndex];
        let imgUrl = '';
        
        if (productType === 'tshirt') {
            imgUrl = (canvasSide === 'front') ? option.getAttribute('data-front') : option.getAttribute('data-back');
        } else {
            imgUrl = option.getAttribute('data-image');
        }

        fabric.Image.fromURL(imgUrl, function(img) {
            img.scaleToWidth(canvas.width);
            img.selectable = false;
            img.evented = false;
            img.crossOrigin = "anonymous";
            canvas.setBackgroundImage(img, canvas.renderAll.bind(canvas));
        });
    }

    function setSide(side) {
        if (canvasSide === side) return;
        
        // Save current design JSON
        designs[canvasSide] = JSON.stringify(canvas.toObject());
        
        canvasSide = side;
        document.querySelectorAll('.view-toggle-group .btn').forEach(b => b.classList.remove('active'));
        document.getElementById('btn-' + side).classList.add('active');

        // Clear and load
        canvas.clear();
        updateBaseImage();
        
        if (designs[side]) {
            canvas.loadFromJSON(designs[side], canvas.renderAll.bind(canvas));
        }
    }

    function addText() {
        const textStr = document.getElementById('text-input').value || 'Dein Text';
        const font = document.getElementById('font-family-select').value;
        const color = document.getElementById('text-color-picker').value;

        const text = new fabric.IText(textStr, {
            left: canvas.width / 2,
            top: canvas.height / 2,
            fontFamily: font,
            fill: color,
            fontSize: 40,
            originX: 'center',
            originY: 'center'
        });

        canvas.add(text);
        canvas.setActiveObject(text);
    }

    function updateSelectedText(prop, value) {
        const obj = canvas.getActiveObject();
        if (obj && (obj.type === 'i-text' || obj.type === 'text')) {
            obj.set(prop, value);
            canvas.renderAll();
        }
    }

    function uploadImage(e) {
        const file = e.target.files[0];
        if (!file) return;

        const reader = new FileReader();
        reader.onload = function(f) {
            const data = f.target.result;
            fabric.Image.fromURL(data, function(img) {
                img.scaleToWidth(150);
                img.set({
                    left: canvas.width / 2,
                    top: canvas.height / 2,
                    originX: 'center',
                    originY: 'center'
                });
                canvas.add(img);
                canvas.setActiveObject(img);
            });
        };
        reader.readAsDataURL(file);
    }

    function generateAIImage() {
        const prompt = document.getElementById('ai-prompt').value;
        if (!prompt) {
            alert("Bitte gib einen Prompt ein.");
            return;
        }

        const btn = document.getElementById('btn-generate-ai');
        const loader = document.getElementById('loading-design');
        
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Generiere...';
        loader.style.display = 'flex';

        const formData = new FormData();
        formData.append('prompt', prompt);

        fetch('generate-ai-design.php', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                fabric.Image.fromURL(data.image_url, function(img) {
                    img.scaleToWidth(200);
                    img.set({
                        left: canvas.width / 2,
                        top: canvas.height / 2,
                        originX: 'center',
                        originY: 'center',
                        crossOrigin: "anonymous"
                    });
                    canvas.add(img);
                    canvas.setActiveObject(img);
                }, { crossOrigin: 'anonymous' });
            } else {
                alert("Fehler bei der KI-Generierung: " + data.error);
            }
        })
        .catch(err => {
            console.error(err);
            alert("Ein Netzwerkfehler ist aufgetreten.");
        })
        .finally(() => {
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-cpu"></i> Design generieren';
            loader.style.display = 'none';
        });
    }

    function deleteActiveObject() {
        const active = canvas.getActiveObject();
        if (active) {
            canvas.remove(active);
        }
    }

    function clearCanvas() {
        if (confirm("Wirklich alles löschen?")) {
            canvas.clear();
            updateBaseImage();
        }
    }

    function simulateProductColor(color) {
        // Simple visual filter to help user visualize
        const wrapper = document.querySelector('.canvas-wrapper');
        if (color === 'black') wrapper.style.filter = 'brightness(0.2)';
        else if (color === 'navy') wrapper.style.filter = 'hue-rotate(200deg) brightness(0.4)';
        else if (color === 'red') wrapper.style.filter = 'hue-rotate(340deg) brightness(0.7)';
        else wrapper.style.filter = 'none';
    }

    function addToCart() {
        // Discard active selection to clean preview
        canvas.discardActiveObject().renderAll();
        
        const canvasData = canvas.toDataURL({
            format: 'png',
            quality: 1
        });

        const formData = new FormData();
        formData.append('design', canvasData);
        formData.append('product_type', productType);
        
        const modelSelect = document.getElementById('model-select');
        const selectedModel = modelSelect.options[modelSelect.selectedIndex];
        const price = selectedModel.dataset.price || 0;

        formData.append('model', modelSelect.value);
        formData.append('price', price);
        formData.append('quantity', document.getElementById('order-quantity').value);
        
        if (productType === 'tshirt') {
            formData.append('size', document.getElementById('order-size').value);
            formData.append('color', document.getElementById('order-color').value);
        }

        const loader = document.getElementById('loading-design');
        loader.style.display = 'flex';

        fetch('save-design.php', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                const cartData = {
                    product_type: productType,
                    model: modelSelect.value,
                    price: price,
                    quantity: document.getElementById('order-quantity').value,
                    design_file: data.file
                };
                
                if (productType === 'tshirt') {
                    cartData.size = document.getElementById('order-size').value;
                    cartData.color = document.getElementById('order-color').value;
                }

                addToCartAJAX(cartData).then(success => {
                    if (success) {
                        window.location.href = 'cart.php';
                    } else {
                        alert("Fehler beim Hinzufügen zum Warenkorb.");
                    }
                    loader.style.display = 'none';
                });
            } else {
                alert("Fehler beim Speichern des Designs: " + data.message);
                loader.style.display = 'none';
            }
        })
        .catch(err => {
            console.error(err);
            alert("Fehler bei der Übertragung.");
            loader.style.display = 'none';
        });
    }

    document.addEventListener('DOMContentLoaded', initCanvas);
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
