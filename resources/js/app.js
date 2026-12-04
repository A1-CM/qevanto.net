const consentKey = 'qevanto-cookie-choice';
const banner = document.querySelector('#consent-banner');
const optionalAnalytics = document.querySelector('#optional-analytics');
const mobileMenu = document.querySelector('#mobile-menu');
const mobileMenuToggle = document.querySelector('#mobile-menu-toggle');
const mobileMenuClose = document.querySelector('#mobile-menu-close');
const pageScrollProgress = document.querySelector('#page-scroll-progress');

let scrollProgressFrame = 0;
const updatePageScrollProgress = () => {
    scrollProgressFrame = 0;

    if (!pageScrollProgress) {
        return;
    }

    const scrollableHeight = document.documentElement.scrollHeight - window.innerHeight;
    const progress = scrollableHeight > 0 ? window.scrollY / scrollableHeight : 0;
    pageScrollProgress.style.transform = `scaleX(${Math.min(1, Math.max(0, progress))})`;
};

const queuePageScrollProgressUpdate = () => {
    if (!scrollProgressFrame) {
        scrollProgressFrame = window.requestAnimationFrame(updatePageScrollProgress);
    }
};

window.addEventListener('scroll', queuePageScrollProgressUpdate, { passive: true });
window.addEventListener('resize', queuePageScrollProgressUpdate);
queuePageScrollProgressUpdate();

const closeMobileMenu = (restoreFocus = true) => {
    if (!mobileMenu || !mobileMenuToggle) {
        return;
    }

    mobileMenu.hidden = true;
    document.body.classList.remove('mobile-menu-open');
    document.documentElement.classList.remove('mobile-menu-open');
    mobileMenuToggle.setAttribute('aria-expanded', 'false');
    mobileMenuToggle.setAttribute('aria-label', 'Open navigation menu');

    if (restoreFocus) {
        mobileMenuToggle.focus();
    }
};

const openMobileMenu = () => {
    if (!mobileMenu || !mobileMenuToggle) {
        return;
    }

    mobileMenu.hidden = false;
    document.body.classList.add('mobile-menu-open');
    document.documentElement.classList.add('mobile-menu-open');
    mobileMenuToggle.setAttribute('aria-expanded', 'true');
    mobileMenuToggle.setAttribute('aria-label', 'Close navigation menu');
    mobileMenuClose?.focus();
};

mobileMenuToggle?.addEventListener('click', () => {
    mobileMenu?.hidden ? openMobileMenu() : closeMobileMenu(false);
});
mobileMenuClose?.addEventListener('click', () => closeMobileMenu());
mobileMenu?.addEventListener('click', (event) => {
    if (event.target === mobileMenu) {
        closeMobileMenu();
    }
});
mobileMenu?.querySelectorAll('a').forEach((link) => {
    link.addEventListener('click', () => closeMobileMenu(false));
});
mobileMenu?.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        event.preventDefault();
        closeMobileMenu();
        return;
    }

    if (event.key !== 'Tab') {
        return;
    }

    const focusableElements = [...mobileMenu.querySelectorAll('a[href], button:not(:disabled)')];
    const firstElement = focusableElements[0];
    const lastElement = focusableElements.at(-1);

    if (event.shiftKey && document.activeElement === firstElement) {
        event.preventDefault();
        lastElement?.focus();
    } else if (!event.shiftKey && document.activeElement === lastElement) {
        event.preventDefault();
        firstElement?.focus();
    }
});

const getCookieChoice = () => {
    try {
        return window.localStorage.getItem(consentKey);
    } catch {
        return null;
    }
};
const saveCookieChoice = (choice) => {
    try {
        window.localStorage.setItem(consentKey, choice);
    } catch {
        // Cookie preferences remain usable for the current page when storage is unavailable.
    }
};

const openConsent = () => {
    if (!banner) {
        return;
    }

    banner.hidden = false;
    document.body.classList.add('consent-open');
    document.documentElement.classList.add('consent-open');
    banner.querySelector('[data-consent="essential"]')?.focus();
};

const closeConsent = () => {
    if (!banner) {
        return;
    }

    banner.hidden = true;
    document.body.classList.remove('consent-open');
    document.documentElement.classList.remove('consent-open');
};

const updateCookieStatus = (choice) => {
    const status = document.querySelector('[data-cookie-status]');
    if (status) {
        status.textContent = choice === 'all'
            ? 'Optional analytics are allowed for this browser. No analytics provider is currently installed.'
            : 'Only essential storage is allowed for this browser.';
    }
};

const existingCookieChoice = getCookieChoice();
if (optionalAnalytics) {
    optionalAnalytics.checked = existingCookieChoice === 'all';
}
if (banner && !existingCookieChoice) {
    openConsent();
}

banner?.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        saveCookieChoice('essential');
        closeConsent();
        return;
    }

    if (event.key !== 'Tab') {
        return;
    }

    const focusableElements = [...banner.querySelectorAll('a[href], button:not(:disabled), input:not(:disabled)')];
    const firstElement = focusableElements[0];
    const lastElement = focusableElements.at(-1);

    if (event.shiftKey && document.activeElement === firstElement) {
        event.preventDefault();
        lastElement?.focus();
    } else if (!event.shiftKey && document.activeElement === lastElement) {
        event.preventDefault();
        firstElement?.focus();
    }
});

document.querySelectorAll('[data-consent]').forEach((button) => {
    button.addEventListener('click', () => {
        const choice = button.dataset.consent === 'save'
            ? (optionalAnalytics?.checked ? 'all' : 'essential')
            : button.dataset.consent;

        saveCookieChoice(choice);
        updateCookieStatus(choice);
        closeConsent();
    });
});

if (existingCookieChoice) {
    updateCookieStatus(existingCookieChoice);
}

document.querySelectorAll('[data-billing-period]').forEach((button) => {
    button.addEventListener('click', () => {
        const period = button.dataset.billingPeriod;

        document.querySelectorAll('[data-billing-period]').forEach((option) => {
            option.setAttribute('aria-pressed', String(option === button));
        });

        document.querySelectorAll('[data-billing-label]').forEach((label) => {
            label.textContent = period === 'annual'
                ? 'Per workspace per year. Indicative price; paid checkout is not active.'
                : 'Per workspace per month. Indicative price; paid checkout is not active.';
        });

        document.querySelectorAll('[data-plan-price]').forEach((price) => {
            price.textContent = period === 'annual' ? price.dataset.annual : price.dataset.monthly;
        });

        document.querySelectorAll('[data-plan-period]').forEach((label) => {
            label.textContent = period === 'annual' ? '/ year' : '/ month';
        });
    });
});

const chatLaunch = document.querySelector('#chat-launch');
const chatPanel = document.querySelector('#chat-panel');
const chatClose = document.querySelector('#chat-close');
const chatForm = document.querySelector('#chat-form');
const chatInput = document.querySelector('#chat-message');
const chatMessages = document.querySelector('#chat-messages');
const chatSendButton = chatForm?.querySelector('button[type="submit"]');

const openChat = () => {
    chatPanel?.classList.add('open');
    chatLaunch?.setAttribute('aria-expanded', 'true');
    chatInput?.focus();
};

const closeChat = () => {
    chatPanel?.classList.remove('open');
    chatLaunch?.setAttribute('aria-expanded', 'false');
    chatLaunch?.focus();
};

chatLaunch?.addEventListener('click', () => {
    chatPanel?.classList.contains('open') ? closeChat() : openChat();
});
chatClose?.addEventListener('click', closeChat);

const appendChatMessage = (message, sender) => {
    const bubble = document.createElement('p');
    bubble.className = `chat-bubble chat-bubble-${sender}`;
    bubble.textContent = message;
    chatMessages?.append(bubble);
    if (chatMessages) {
        chatMessages.scrollTop = chatMessages.scrollHeight;
    }
    return bubble;
};

const sendChatMessage = async (message) => {
    const question = message.trim();
    if (!question || !chatPanel || !chatMessages || !chatSendButton) {
        return;
    }

    appendChatMessage(question, 'user');
    if (chatInput) {
        chatInput.value = '';
    }
    chatSendButton.disabled = true;
    const pendingBubble = appendChatMessage('Thinking…', 'assistant');

    try {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
        const response = await fetch(chatPanel.dataset.endpoint, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken ?? '',
            },
            body: JSON.stringify({ message: question }),
        });
        const result = await response.json();
        if (!response.ok || typeof result.answer !== 'string') {
            throw new Error('Assistant request failed');
        }
        pendingBubble.textContent = result.answer;
    } catch {
        pendingBubble.textContent = 'I could not answer just now. Please use the Contact page and the Qevanto team can help.';
    } finally {
        chatSendButton.disabled = false;
        chatInput?.focus();
        chatMessages.scrollTop = chatMessages.scrollHeight;
    }
};

chatForm?.addEventListener('submit', (event) => {
    event.preventDefault();
    sendChatMessage(chatInput?.value ?? '');
});

chatPanel?.addEventListener('click', (event) => {
    const suggestion = event.target.closest('[data-chat-suggestion]');
    if (!suggestion) {
        return;
    }

    event.preventDefault();
    openChat();
    sendChatMessage(suggestion.dataset.chatSuggestion ?? '');
});

const evaluationCaseSelect = document.querySelector('#evaluation-case');
const evaluationCriteriaContainer = document.querySelector('[data-evaluation-criteria-container]');
const criterionOutcomes = [
    ['pass', 'Pass'],
    ['fail', 'Fail'],
    ['needs_review', 'Needs review'],
    ['not_applicable', 'Not applicable'],
];

const renderEvaluationCriteria = () => {
    if (!evaluationCaseSelect || !evaluationCriteriaContainer) {
        return;
    }

    let criteria = [];

    try {
        criteria = JSON.parse(evaluationCaseSelect.selectedOptions[0]?.dataset.criteria ?? '[]');
    } catch {
        criteria = [];
    }

    evaluationCriteriaContainer.replaceChildren();
    if (!Array.isArray(criteria) || criteria.length === 0) {
        return;
    }

    const fieldset = document.createElement('fieldset');
    fieldset.className = 'field';
    fieldset.style.border = '0';
    fieldset.style.padding = '0';
    fieldset.style.margin = '0 0 12px';

    const legend = document.createElement('legend');
    legend.textContent = 'Assessment criteria';
    legend.style.fontSize = '12px';
    legend.style.fontWeight = '600';
    legend.style.marginBottom = '8px';
    fieldset.append(legend);

    criteria.forEach((criterion, index) => {
        const field = document.createElement('div');
        field.className = 'field';

        const label = document.createElement('label');
        label.htmlFor = `criterion-outcome-${index}`;
        label.textContent = criterion;

        const select = document.createElement('select');
        select.id = `criterion-outcome-${index}`;
        select.name = `criterion_outcomes[${index}]`;
        select.required = true;
        select.add(new Option('Choose an outcome', ''));
        criterionOutcomes.forEach(([value, text]) => select.add(new Option(text, value)));

        field.append(label, select);
        fieldset.append(field);
    });

    evaluationCriteriaContainer.append(fieldset);
};

evaluationCaseSelect?.addEventListener('change', renderEvaluationCriteria);

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && chatPanel?.classList.contains('open')) {
        closeChat();
    }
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

document.querySelectorAll('[data-execution-task-list]').forEach((executionTaskList) => {
    const getTaskRows = () => [...executionTaskList.querySelectorAll('[data-execution-task-row]')];

    const reindexTasks = () => {
        getTaskRows().forEach((row, index) => {
            row.querySelectorAll('[name]').forEach((field) => {
                field.name = field.name.replace(/tasks\[\d+\]/, `tasks[${index}]`);
            });
            const removeButton = row.querySelector('[data-remove-execution-task]');
            removeButton.style.display = index === 0 ? 'none' : 'inline-flex';
        });
    };

    executionTaskList.addEventListener('click', (event) => {
        if (event.target.closest('[data-remove-execution-task]')) {
            event.target.closest('[data-execution-task-row]').remove();
            reindexTasks();
        }
    });

    executionTaskList.closest('form')?.querySelector('[data-add-execution-task]')?.addEventListener('click', () => {
        const rows = getTaskRows();
        const row = rows[0].cloneNode(true);
        row.querySelectorAll('input, textarea').forEach((field) => {
            field.value = '';
        });
        row.querySelectorAll('select').forEach((field) => {
            field.selectedIndex = 0;
        });
        executionTaskList.append(row);
        reindexTasks();
    });

    reindexTasks();
});

const workspaceSidebar = document.querySelector('#workspace-sidebar');
const workspaceSidebarScrim = document.querySelector('.workspace-sidebar-scrim');
const workspaceSidebarToggle = document.querySelector('[data-sidebar-toggle]');
const closeWorkspaceSidebar = () => {
    workspaceSidebar?.classList.remove('is-open');
    workspaceSidebarScrim?.classList.remove('is-open');
    workspaceSidebarToggle?.setAttribute('aria-expanded', 'false');
    document.body.classList.remove('workspace-navigation-open');
};

workspaceSidebarToggle?.addEventListener('click', () => {
    const isOpen = workspaceSidebar?.classList.toggle('is-open') ?? false;
    workspaceSidebarScrim?.classList.toggle('is-open', isOpen);
    workspaceSidebarToggle.setAttribute('aria-expanded', String(isOpen));
    document.body.classList.toggle('workspace-navigation-open', isOpen);
});
workspaceSidebarScrim?.addEventListener('click', closeWorkspaceSidebar);
workspaceSidebar?.querySelectorAll('nav a').forEach((link) => {
    link.addEventListener('click', closeWorkspaceSidebar);
});

let lastWorkspaceDialogTrigger = null;
document.querySelectorAll('[data-open-dialog]').forEach((trigger) => {
    trigger.addEventListener('click', () => {
        const dialog = document.getElementById(trigger.dataset.openDialog);
        if (!(dialog instanceof HTMLDialogElement)) {
            return;
        }

        lastWorkspaceDialogTrigger = trigger;
        if (dialog.id === 'workspace-help-dialog') {
            const pageHeading = document.querySelector('.app-main-content h1')?.textContent?.trim();
            const pageSummary = document.querySelector('.app-main-content .subhead')?.textContent?.trim();
            const helpContext = dialog.querySelector('[data-help-context]');
            if (helpContext) {
                helpContext.textContent = pageHeading
                    ? `${pageHeading}${pageSummary ? ` — ${pageSummary}` : ''}`
                    : 'Use the workspace navigation to review records, access, and team activity.';
            }
        }

        dialog.showModal();
        dialog.querySelector('[data-close-dialog]')?.focus();
    });
});

document.querySelectorAll('.workspace-dialog').forEach((dialog) => {
    dialog.querySelector('[data-close-dialog]')?.addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) {
            dialog.close();
        }
    });
    dialog.addEventListener('close', () => lastWorkspaceDialogTrigger?.focus());
});

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        closeWorkspaceSidebar();
    }
});
