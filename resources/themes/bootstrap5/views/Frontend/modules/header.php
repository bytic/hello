<?php
$headerUrl = isset($headerUrl) ? $headerUrl : '';
$logoPath = isset($logoPath) ? $logoPath : '/images/logo-white-full.png';
?>
<div id="header" class="header text-center pt-5 pt-md-7 px-3">
    <div id="logo">
        <a href="<?php echo $headerUrl; ?>" title="<?php echo config('app.name') ?>">
            <img src="<?php echo asset($logoPath) ?>"
                 class="img-fluid"
                 alt="<?php echo config('app.name') ?>"/>
        </a>
    </div>
    <h1 class="title h4 fw-semibold mt-4 mb-0"><?php echo $this->headerTitle; ?></h1>
</div>