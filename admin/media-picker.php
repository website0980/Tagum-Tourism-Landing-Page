<?php
/**
 * Media Picker - Select from DB media_files or upload new (optional)
 * For use in add-*.php modules
 * DB: tagum_media.media_files (id, name, type, file_path)
 */
?>
<div class="form-group media-picker">
    <label>Image</label>
    <input type="hidden" name="image" value="<?php echo htmlspecialchars($storedImage ?? $image ?? ''); ?>">
    <?php if (!empty($image)): ?>
        <div class="current-image-wrap">
            <img src="<?php echo htmlspecialchars($image); ?>" alt="Current image preview" style="max-width:200px; border-radius:8px; display:block;" loading="lazy">
            <p class="current-filename">Current file: <?php echo htmlspecialchars(basename($image)); ?></p>
            <p class="image-option-hint">To <strong>keep</strong> this image, leave the file field empty and save. To <strong>replace</strong> it, choose a new file below.</p>
            <button type="button" class="btn btn-primary" onclick="document.getElementById('image-file').click();">Replace with new image</button>
        </div>
    <?php else: ?>
        <p class="image-option-hint">Upload an image for this destination.</p>
        <button type="button" class="btn btn-primary" onclick="document.getElementById('image-file').click();">Choose image</button>
    <?php endif; ?>
    <input type="file" id="image-file" name="image_file" accept="image/*" style="display:none;" <?php echo !$image ? 'required' : ''; ?>>
    <?php if (!empty($enableListingThumbnail)): ?>
        <input type="file" id="image-thumbnail-file" name="image_thumbnail" accept="image/jpeg" hidden>
    <?php endif; ?>
    <div id="image-preview" style="margin-top:10px;"></div>
    <small>Optional. Uploads when you click Save.<?php if (!empty($enableListingThumbnail)): ?> A smaller card image is generated automatically.<?php endif; ?></small>
</div>

<script>
document.getElementById('image-file').onchange = function(e) {
    const file = e.target.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(ev) {
            const image = document.createElement('img');
            image.src = ev.target.result;
            image.alt = `Selected image preview: ${file.name}`;
            image.style.maxWidth = '200px';
            image.loading = 'lazy';
            const preview = document.getElementById('image-preview');
            preview.replaceChildren(image, document.createTextNode(` Selected: ${file.name}`));
        };
        reader.readAsDataURL(file);
    }
};
</script>

<?php if (!empty($enableListingThumbnail)): ?>
<script>
const listingImageForm = document.getElementById('image-file')?.form;
const listingImageInput = document.getElementById('image-file');
const listingThumbnailInput = document.getElementById('image-thumbnail-file');

listingImageForm?.addEventListener('submit', async event => {
    if (listingImageForm.dataset.thumbnailReady === 'true') return;
    const file = listingImageInput.files[0];
    if (!file || typeof createImageBitmap !== 'function' || typeof DataTransfer !== 'function') return;

    event.preventDefault();
    try {
        const bitmap = await createImageBitmap(file);
        const scale = Math.min(1, 640 / bitmap.width, 480 / bitmap.height);
        const canvas = document.createElement('canvas');
        canvas.width = Math.max(1, Math.round(bitmap.width * scale));
        canvas.height = Math.max(1, Math.round(bitmap.height * scale));
        canvas.getContext('2d').drawImage(bitmap, 0, 0, canvas.width, canvas.height);
        bitmap.close();

        const thumbnail = await new Promise(resolve => canvas.toBlob(resolve, 'image/jpeg', 0.78));
        if (thumbnail) {
            const transfer = new DataTransfer();
            const thumbnailName = file.name.replace(/\.[^.]+$/, '') + '-thumb.jpg';
            transfer.items.add(new File([thumbnail], thumbnailName, { type: 'image/jpeg' }));
            listingThumbnailInput.files = transfer.files;
        }
    } catch (error) {
        listingThumbnailInput.value = '';
    }

    listingImageForm.dataset.thumbnailReady = 'true';
    if (event.submitter) {
        listingImageForm.requestSubmit(event.submitter);
    } else {
        listingImageForm.requestSubmit();
    }
});
</script>
<?php endif; ?>

<script>
function updateMediaPath(select) {
    const option = select.selectedOptions[0];
    const path = option.dataset.path;
    const preview = option.dataset.preview;
    
    if (path) {
        document.getElementById('media-preview').src = preview;
        document.getElementById('media-preview').style.display = 'block';
        document.getElementById('media-path').textContent = path;
        document.getElementById('selected-media-path').value = path;
    } else {
        document.getElementById('media-preview').style.display = 'none';
        document.getElementById('media-path').textContent = '';
        document.getElementById('selected-media-path').value = '';
    }
}

function handleLocalUpload(event) {
    const file = event.target.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('media-preview').src = e.target.result;
            document.getElementById('media-preview').style.display = 'block';
            document.getElementById('media-path').textContent = file.name;
            document.getElementById('selected-media-path').value = file.name;
        };
        reader.readAsDataURL(file);
    }
}


// Handle return from media-manager
<?php if (isset($_GET['new_media_id'])): ?>
document.querySelector('select[name="media_id"]').value = '<?php echo $_GET['new_media_id']; ?>';
updateMediaPath(document.querySelector('select[name="media_id"]'));
<?php endif; ?>
</script>

<style>
.media-picker .media-preview {
    background: var(--light-gray);
    padding: 1rem;
    border-radius: 8px;
    margin-bottom: 1rem;
}
</style>
