<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once ROOT . '/includes/view.php';
require_once ROOT . '/includes/queries.php';
$page = 'queries';
$title = 'SQL Queries';
$result = null;
$selected = null;
$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $selected = positive_id($_POST['query_number'] ?? '');
        $result = execute_demo_query($selected);
    } catch (Throwable $e) { $error = problem_message($e); }
}
require ROOT . '/includes/header.php';
?>
<p class="intro">Run the ten predefined SQL examples. Changes in queries 9 and 10 are rolled back after the demonstration.</p>
<?php if ($error): ?><div class="notice error" role="alert"><?= h($error) ?></div><?php endif; ?>
<div class="query-grid">
<?php foreach ($queries as $number => [$name,$sql]): ?>
    <section class="panel query-panel">
        <div class="query-number">QUERY <?= str_pad((string) $number, 2, '0', STR_PAD_LEFT) ?></div>
        <h2><?= h($name) ?></h2>
        <pre><code><?= h($sql) ?></code></pre>
        <form method="post" action="<?= h(page_link('queries')) ?>">
            <input type="hidden" name="query_number" value="<?= h($number) ?>">
            <button type="submit" class="button secondary-button">Execute query</button>
        </form>
        <?php if ($selected === $number && $result): ?>
        <div class="query-result"><h3>Output</h3>
        <?php data_table($result['rows'], array_combine($result['columns'], $result['columns'])); ?>
        </div>
        <?php endif; ?>
    </section>
<?php endforeach; ?>
</div>
<?php require ROOT . '/includes/footer.php'; ?>
