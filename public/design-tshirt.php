<?php
include '../includes/header.php';
?>

<div class="container">
    <h1>T-Shirt Designer</h1>
    <div class="editor-container">
        <!-- Sidebar Controls -->
        <div class="editor-sidebar">
            <div class="control-group">
                <h3>Add Elements</h3>
                <button id="add-text" class="btn">Add Text</button>
                <input type="file" id="image-upload" accept="image/*" style="display: none;">
                <button id="upload-trigger" class="btn">Upload Image</button>
                <button id="generate-ai" class="btn btn-ai">Generate Design (AI)</button>
            </div>

            <div class="control-group" id="text-controls" style="display: none;">
                <h3>Text Controls</h3>
                <input type="text" id="text-input" placeholder="Enter text...">
                <select id="font-family">
                    <option value="Arial">Arial</option>
                    <option value="Helvetica">Helvetica</option>
                    <option value="Times New Roman">Times New Roman</option>
                    <option value="Courier New">Courier New</option>
                    <option value="Impact">Impact</option>
                </select>
                <input type="color" id="text-color" value="#000000">
            </div>

            <div class="control-group" id="object-controls" style="display: none;">
                <h3>Element Controls</h3>
                <button id="remove-selected" class="btn btn-danger">Delete Selected</button>
                <button id="bring-forward" class="btn">Bring Forward</button>
                <button id="send-backwards" class="btn">Send Backward</button>
            </div>

            <div class="control-group">
                <h3>Actions</h3>
                <button id="save-design" class="btn btn-success">Save & Add to Cart</button>
            </div>
            
            <div id="status-messages"></div>
        </div>

        <!-- Canvas Area -->
        <div class="editor-canvas-wrapper">
            <div class="mockup-container" id="mockup-container">
                <!-- T-Shirt Mockup -->
                <img src="assets/images/basic_front.jpg" id="tshirt-mockup" alt="T-Shirt Mockup">
                
                <!-- Print Area Overlay -->
                <div class="print-area-container">
                    <canvas id="tshirt-canvas"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Load Fabric.js from CDN -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/fabric.js/5.3.1/fabric.min.js"></script>
<script src="assets/js/editor.js"></script>

<link rel="stylesheet" href="assets/css/editor.css">

<?php
include '../includes/footer.php';
?>
