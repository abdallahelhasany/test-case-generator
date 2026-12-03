const typeAttr = 'data-for';

function applyType(row) {
    const type = row.querySelector('[data-type-select]').value;
    row.querySelectorAll(`[${typeAttr}]`).forEach((box) => {
        const applies = box.getAttribute(typeAttr).split(' ').includes(type);
        box.hidden = !applies;
        box.querySelectorAll('input, select').forEach((input) => {
            input.disabled = !applies;
        });
    });
}

function reindex(list) {
    list.querySelectorAll('[data-field-row]').forEach((row, index) => {
        row.querySelector('[data-row-number]').textContent = String(index + 1);
        row.querySelectorAll('[name]').forEach((input) => {
            input.name = input.name.replace(/fields\[[^\]]*\]/, `fields[${index}]`);
        });
    });
}

document.addEventListener('DOMContentLoaded', () => {
    const list = document.querySelector('[data-field-list]');
    if (!list) {
        return;
    }
    const template = document.querySelector('[data-field-template]');
    list.querySelectorAll('[data-field-row]').forEach(applyType);

    list.addEventListener('change', (event) => {
        if (event.target.matches('[data-type-select]')) {
            applyType(event.target.closest('[data-field-row]'));
        }
    });
    list.addEventListener('click', (event) => {
        const remove = event.target.closest('[data-remove-row]');
        if (remove && list.querySelectorAll('[data-field-row]').length > 1) {
            remove.closest('[data-field-row]').remove();
            reindex(list);
        }
    });
    document.querySelector('[data-add-row]').addEventListener('click', () => {
        list.appendChild(template.content.cloneNode(true));
        reindex(list);
        applyType(list.lastElementChild);
    });
});

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-copy]').forEach((button) => {
        button.addEventListener('click', async () => {
            const source = document.getElementById(button.dataset.copy);
            try {
                await navigator.clipboard.writeText(source.textContent);
                button.textContent = 'Copied';
            } catch {
                button.textContent = 'Select and copy manually';
            }
        });
    });
});
