const consentKey = 'qevanto-cookie-choice';
const banner = document.querySelector('#consent-banner');

if (banner && !localStorage.getItem(consentKey)) {
    banner.classList.add('show');
}

document.querySelectorAll('[data-consent]').forEach((button) => {
    button.addEventListener('click', () => {
        localStorage.setItem(consentKey, button.dataset.consent);
        banner?.classList.remove('show');
    });
});

document.querySelector('[data-cookie-settings]')?.addEventListener('click', (event) => {
    event.preventDefault();
    localStorage.removeItem(consentKey);
    banner?.classList.add('show');
});

document.querySelector('#chat-launch')?.addEventListener('click', () => {
    document.querySelector('#chat-panel')?.classList.toggle('open');
});

const recordSource = document.querySelector('#source');
const importField = document.querySelector('[data-import-field]');
const importFile = document.querySelector('[data-import-file]');

const updateImportField = () => {
    const isImport = recordSource?.value === 'import';
    if (importField) {
        importField.style.display = isImport ? 'block' : 'none';
    }
    if (importFile) {
        importFile.required = Boolean(isImport);
    }
};

recordSource?.addEventListener('change', updateImportField);
updateImportField();

document.querySelectorAll('[data-task-list]').forEach((workflowTaskList) => {
    const getTaskRows = () => [...workflowTaskList.querySelectorAll('[data-task-row]')];

    const updateDependencyOptions = () => {
        const rows = getTaskRows();
        rows.forEach((row, taskIndex) => {
            const select = row.querySelector('[data-task-dependencies]');
            const selectedValues = [...select.selectedOptions].map((option) => option.value);
            select.replaceChildren();
            rows.slice(0, taskIndex).forEach((earlierTask, earlierIndex) => {
                const taskName = earlierTask.querySelector('input[name$="[name]"]').value.trim();
                const option = new Option(taskName || `Task ${earlierIndex + 1}`, String(earlierIndex));
                option.selected = selectedValues.includes(option.value);
                select.add(option);
            });
        });
    };

    const reindexTasks = () => {
        getTaskRows().forEach((row, index) => {
            row.dataset.taskIndex = String(index);
            row.querySelector('h3').textContent = `Task ${index + 1}`;
            row.querySelectorAll('[name]').forEach((field) => {
                field.name = field.name.replace(/tasks\[\d+\]/, `tasks[${index}]`);
            });
            const removeButton = row.querySelector('[data-remove-task]');
            removeButton.style.display = index === 0 ? 'none' : 'inline-flex';
        });
        updateDependencyOptions();
    };

    workflowTaskList.addEventListener('input', updateDependencyOptions);
    workflowTaskList.addEventListener('change', updateDependencyOptions);
    workflowTaskList.addEventListener('click', (event) => {
        if (event.target.closest('[data-remove-task]')) {
            event.target.closest('[data-task-row]').remove();
            reindexTasks();
        }
    });

    workflowTaskList.closest('form')?.querySelector('[data-add-task]')?.addEventListener('click', () => {
        const rows = getTaskRows();
        const row = rows[0].cloneNode(true);
        row.querySelectorAll('input, textarea').forEach((field) => {
            field.value = '';
        });
        row.querySelectorAll('select').forEach((field) => {
            field.selectedIndex = 0;
        });
        workflowTaskList.append(row);
        reindexTasks();
    });

    reindexTasks();
});
