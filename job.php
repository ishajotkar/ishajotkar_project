<?php include 'header.php'; ?>
<div class="container">
  <h2>Job Application</h2>
  <form action="submit_job.php" method="post">
    <input name="name" class="form-control mb-2" placeholder="Full name" required>
    <input name="phone" class="form-control mb-2" placeholder="Phone" required>
    <input name="experience" class="form-control mb-2" placeholder="Experience">
    <textarea name="skills" class="form-control mb-2" placeholder="Skills"></textarea>
    <button class="btn btn-primary">Apply</button>
  </form>
</div>
<?php include 'footer.php'; ?>
