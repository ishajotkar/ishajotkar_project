<?php
include 'header.php';
?>

<div class="container">
  <h2>Shop Gallery</h2>
  <p>Photos of our shop — exterior, interior, shelves and team.</p>

  <?php
  // Try multiple possible folders (common typos: shop / shops)
  $possibleDirs = [
    __DIR__ . '/assets/images/shop/',
    __DIR__ . '/assets/images/shops/',
  ];

  $webPaths = [
    BASE_URL . '/assets/images/shop/',
    BASE_URL . '/assets/images/shops/',
  ];

  $images = [];
  $webPathUsed = null;

  foreach ($possibleDirs as $idx => $d) {
    if (is_dir($d)) {
      $files = scandir($d);
      foreach ($files as $f) {
        $ext = strtolower(pathinfo($f, PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg','jpeg','png','webp','gif'])) {
          // skip hidden files and directories
          if ($f === '.' || $f === '..') continue;
          $images[] = [
            'file' => $f,
            'path' => $d . $f,
            'web'  => $webPaths[$idx] . $f
          ];
        }
      }
      if (!empty($images)) {
        $webPathUsed = $webPaths[$idx];
        break; // stop at first folder that contains images
      }
    }
  }

  // Optionally sort images by filename (or filemtime for newest-first)
  usort($images, function($a,$b){
    // sort newest first by filemtime if possible
    $ta = @filemtime($a['path']) ?: 0;
    $tb = @filemtime($b['path']) ?: 0;
    return $tb - $ta;
  });

  // limit to 5 images (change if you want more)
  $images = array_slice($images, 0, 5);
  ?>

  <?php if (empty($images)): ?>
    <div class="alert alert-info">
      No shop photos yet. Upload images to <code>assets/images/shop/</code> or <code>assets/images/shops/</code> and refresh.
      <br>
      Quick checks: folder name must match the paths above, files must be readable by the web server, and extensions should be jpg/jpeg/png/webp/gif.
    </div>
  <?php else: ?>
    <div class="row">
      <?php foreach ($images as $i => $img): 
        $src = $img['web'];
        // build a nicer caption from filename
        $caption = pathinfo($img['file'], PATHINFO_FILENAME);
        $caption = str_replace(['_','-'], ' ', $caption);
        $caption = ucwords($caption);
      ?>
      <div class="col-6 col-sm-4 col-md-3 mb-3">
        <div class="card h-100">
          <a href="#" data-bs-toggle="modal" data-bs-target="#galleryModal" 
             data-img="<?php echo htmlspecialchars($src); ?>" 
             data-caption="<?php echo htmlspecialchars($caption); ?>">
            <img src="<?php echo htmlspecialchars($src); ?>" class="card-img-top" style="height:160px;object-fit:cover" alt="<?php echo htmlspecialchars($caption); ?>">
          </a>
          <div class="card-body p-2">
            <small class="text-muted"><?php echo htmlspecialchars($caption); ?></small>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<!-- Modal for lightbox -->
<div class="modal fade" id="galleryModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-body p-0">
        <img id="galleryModalImg" src="" alt="" style="width:100%;height:auto;display:block;">
      </div>
      <div class="modal-footer">
        <small id="galleryModalCaption" class="me-auto"></small>
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function(){
  var galleryModal = document.getElementById('galleryModal');
  if (galleryModal) {
    galleryModal.addEventListener('show.bs.modal', function (event) {
      var button = event.relatedTarget;
      var img = button.getAttribute('data-img');
      var caption = button.getAttribute('data-caption');
      document.getElementById('galleryModalImg').src = img;
      document.getElementById('galleryModalCaption').textContent = caption;
    });
  }
});
</script>

<?php include 'footer.php'; ?>
