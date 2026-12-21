<!doctype html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Secure checkout | Waterfront Mom Club</title>
<link rel="stylesheet" href="assets.php?file=style">
<script defer src="assets.php?file=script&amp;v=<?= h(filemtime(dirname(__DIR__).'/public/club.js')) ?>"></script>
</head><body>
<main class="narrow">
    <p class="kicker">The Waterfront Mom Club</p><h1>Opening secure checkout</h1>
    <p>If checkout doesn’t open automatically, select Continue to checkout. Use this same link if the connection is slow.</p>
    <p><a class="button" href="<?= h($url) ?>" rel="noreferrer" data-wf-stripe-handoff>Continue to checkout</a></p>
    <p><a href="index.php?view=profile#membership-billing">Back to My Membership</a></p>
</main>
</body></html>
