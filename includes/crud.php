<?php
require_once ROOT . '/includes/view.php';
$module = $modules[$page];
$title = $module['title'];
$error = null;
$values = [];
$formMode = null;
$recordId = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $action = $_POST['action'] ?? '';
        $id = !empty($_POST['id']) ? positive_id($_POST['id']) : null;
        if ($action === 'delete') {
            if (!$id) throw new RuntimeException('Choose a record to delete.');
            if ($page === 'order_items') delete_item($id);
            else {
                if ($page === 'inventory') check_inventory_identity($id);
                run("DELETE FROM {$module['table']} WHERE {$module['id']}=?", [$id]);
            }
            flash('Record deleted.');
            redirect_to('pages/' . $page . '.php');
        }
        if ($action !== 'save') throw new RuntimeException('Choose a valid action.');
        if ($id && !one("SELECT {$module['id']} FROM {$module['table']} WHERE {$module['id']}=?", [$id])) {
            throw new RuntimeException('Record not found.');
        }
        $data = read_fields($module['fields'], $_POST);
        if ($page === 'inventory' && $id) check_inventory_identity($id, $data);
        if ($page === 'order_items') save_item($id, $data);
        else {
            if ($page === 'delivery') check_delivery_partner($data, $id);
            save_record($module, $id, $data);
        }
        flash($id ? 'Record updated.' : 'Record added.');
        redirect_to('pages/' . $page . '.php');
    } catch (Throwable $e) {
        $error = problem_message($e);
        if (($_POST['action'] ?? '') === 'save') {
            $formMode = 'save';
            $recordId = !empty($_POST['id']) ? $_POST['id'] : null;
            $values = $_POST;
        }
    }
} elseif (isset($_GET['edit'])) {
    try {
        $recordId = positive_id($_GET['edit']);
        $values = one("SELECT * FROM {$module['table']} WHERE {$module['id']}=?", [$recordId]);
        if (!$values) throw new RuntimeException('Record not found.');
        $formMode = 'save';
    } catch (Throwable $e) { $error = problem_message($e); }
} elseif (isset($_GET['delete'])) {
    try {
        $recordId = positive_id($_GET['delete']);
        if (!one("SELECT {$module['id']} FROM {$module['table']} WHERE {$module['id']}=?", [$recordId])) throw new RuntimeException('Record not found.');
        $formMode = 'delete';
    } catch (Throwable $e) { $error = problem_message($e); }
} elseif (isset($_GET['new'])) {
    $formMode = 'save';
    $values = ['assigned_at'=>date('Y-m-d'),'quantity'=>1,'reorder_level'=>5];
}
$records = rows($module['list']);
require ROOT . '/includes/header.php';
?>
<?php if ($error): ?><div class="notice error" role="alert"><?= h($error) ?></div><?php endif; ?>
<?php if ($formMode === 'delete'): ?>
    <?php confirmation($page, $module['singular'], $recordId); ?>
<?php elseif ($formMode === 'save'): ?>
    <section class="panel form-panel">
        <h2><?= $recordId ? 'Edit' : 'Add' ?> <?= h($module['singular']) ?></h2>
        <?php if ($page === 'order_items'): ?><p>Stock and order totals are updated when you save.</p><?php endif; ?>
        <form method="post">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= h($recordId ?? '') ?>">
            <div class="form-grid"><?php render_fields($module['fields'], $values); ?></div>
            <div class="form-actions"><button class="button" type="submit">Save record</button>
            <a class="button secondary-button" href="<?= h(page_link($page)) ?>">Cancel</a></div>
        </form>
    </section>
<?php endif; ?>
<section class="panel">
    <div class="panel-heading"><div><h2><?= h($title) ?> records</h2><p><?= count($records) ?> records in the database</p></div>
    <a class="button" href="<?= h(page_link($page, 'new=1')) ?>">+ Add <?= h($module['singular']) ?></a></div>
    <?php data_table($records, $module['columns'], $page, $module['id']); ?>
</section>
<?php require ROOT . '/includes/footer.php'; ?>
