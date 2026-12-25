<?php
function page_link($page, $query = '') {
    return BASE . '/pages/' . $page . '.php' . ($query ? '?' . $query : '');
}
function render_fields($fields, $values) {
    foreach ($fields as $name => $field) {
        $value = $values[$name] ?? '';
        $type = $field['type'];
        echo '<label class="form-field"><span>' . h($field['label']) . '</span>';
        if ($type === 'select' || $type === 'choice') {
            echo '<select name="' . h($name) . '" required><option value="">Choose an option</option>';
            if ($type === 'select') {
                foreach (rows($field['sql']) as $option) {
                    $key = $option[$field['value']];
                    echo '<option value="' . h($key) . '"' . ((string) $key === (string) $value ? ' selected' : '') . '>' . h($option[$field['text']]) . '</option>';
                }
            } else {
                foreach ($field['options'] as $option) {
                    echo '<option value="' . h($option) . '"' . ($option === $value ? ' selected' : '') . '>' . h($option) . '</option>';
                }
            }
            echo '</select>';
        } else {
            $htmlType = ['number'=>'number','positive'=>'number','decimal'=>'number','email'=>'email','date'=>'date'][$type] ?? 'text';
            $extra = $type === 'decimal' ? ' min="0.01" step="0.01"' : '';
            if ($type === 'number' || $type === 'positive') $extra = ' min="' . ($type === 'positive' ? '1' : '0') . '" step="1" max="1000000"';
            echo '<input type="' . $htmlType . '" name="' . h($name) . '" value="' . h($value) . '" maxlength="' . h($field['max'] ?? 150) . '" required' . $extra . '>';
        }
        echo '</label>';
    }
}
function data_table($records, $columns, $page = null, $idName = null) {
    if (!$records) {
        echo '<p class="empty">No records to display.</p>';
        return;
    }
    echo '<div class="table-wrap"><table><thead><tr>';
    foreach ($columns as $label) echo '<th>' . h($label) . '</th>';
    if ($page) echo '<th>Actions</th>';
    echo '</tr></thead><tbody>';
    foreach ($records as $record) {
        echo '<tr>';
        foreach ($columns as $key => $label) {
            $value = $record[$key] ?? '';
            $low = $page === 'inventory' && $key === 'quantity' && (int) $value < (int) $record['reorder_level'];
            if (in_array($key, ['price','unit_price','total_amount'], true)) $value = money($value);
            echo '<td>' . ($low ? '<span class="pill warning">' . h($value) . ' · Low</span>' : h($value)) . '</td>';
        }
        if ($page) {
            $id = $record[$idName];
            echo '<td class="actions"><a href="' . h(page_link($page, 'edit=' . $id)) . '">Edit</a>';
            echo '<a class="danger-link" href="' . h(page_link($page, 'delete=' . $id)) . '">Delete</a></td>';
        }
        echo '</tr>';
    }
    echo '</tbody></table></div>';
}
function confirmation($page, $singular, $id) {
    ?>
    <section class="panel form-panel">
        <h2>Delete <?= h($singular) ?> #<?= h($id) ?></h2>
        <p>This action removes the record. Related records may prevent deletion.</p>
        <form method="post" class="form-actions">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?= h($id) ?>">
            <button class="button danger" type="submit">Confirm delete</button>
            <a class="button secondary-button" href="<?= h(page_link($page)) ?>">Cancel</a>
        </form>
    </section>
    <?php
}
