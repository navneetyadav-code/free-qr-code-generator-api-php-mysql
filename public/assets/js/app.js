document.addEventListener('DOMContentLoaded', () => {
  const body = document.body;
  const themeKey = 'qr-platform-theme';
  const sidebar = document.getElementById('sidebar');
  const sidebarToggle = document.querySelector('[data-sidebar-toggle]');

  const applyTheme = (theme) => {
    body.classList.toggle('theme-dark', theme === 'dark');
    document.querySelectorAll('[data-theme-label]').forEach((label) => {
      label.textContent = theme === 'dark' ? 'Light mode' : 'Dark mode';
    });
    localStorage.setItem(themeKey, theme);
  };

  applyTheme(localStorage.getItem(themeKey) || 'light');

  document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
    button.addEventListener('click', () => {
      applyTheme(body.classList.contains('theme-dark') ? 'light' : 'dark');
    });
  });

  if (sidebar && sidebarToggle) {
    sidebarToggle.addEventListener('click', () => {
      sidebar.classList.toggle('open');
    });
  }

  document.querySelectorAll('[data-copy-text]').forEach((button) => {
    button.addEventListener('click', async () => {
      try {
        await navigator.clipboard.writeText(button.getAttribute('data-copy-text') || '');
        const original = button.textContent;
        button.textContent = 'Copied';
        button.classList.add('copied');
        setTimeout(() => {
          button.textContent = original;
          button.classList.remove('copied');
        }, 1200);
      } catch (error) {
        console.error(error);
      }
    });
  });

  const checkAll = document.querySelector('[data-check-all]');
  if (checkAll) {
    checkAll.addEventListener('change', () => {
      document.querySelectorAll('.row-check').forEach((checkbox) => {
        checkbox.checked = checkAll.checked;
      });
    });
  }

  const qrForm = document.querySelector('[data-qr-form]');
  if (qrForm) {
    const modeSelect = qrForm.querySelector('[data-mode-select]');
    const typeSelect = qrForm.querySelector('[data-qr-type-select]');
    const dynamicFields = qrForm.querySelectorAll('[data-dynamic-only]');
    const typedBlocks = qrForm.querySelectorAll('[data-static-type]');
    const steps = Array.from(qrForm.querySelectorAll('.wizard-step'));
    const tabs = Array.from(qrForm.querySelectorAll('.wizard-tab'));
    const prevButton = qrForm.querySelector('[data-step-prev]');
    const nextButton = qrForm.querySelector('[data-step-next]');
    const submitButton = qrForm.querySelector('button[type="submit"]');
    const previewEndpoint = qrForm.getAttribute('data-preview-endpoint');
    const previewImage = qrForm.querySelector('[data-preview-image]');
    const previewShort = qrForm.querySelector('[data-preview-short]');
    const previewDestination = qrForm.querySelector('[data-preview-destination]');
    const previewVerification = qrForm.querySelector('[data-preview-verification]');
    const previewMode = qrForm.querySelector('[data-preview-mode]');
    let activeStep = 1;
    let previewTimer = null;

    const setStep = (step) => {
      activeStep = step;
      steps.forEach((panel) => panel.classList.toggle('active', Number(panel.dataset.step) === step));
      tabs.forEach((tab) => tab.classList.toggle('active', Number(tab.dataset.stepTarget) === step));
      prevButton.style.visibility = step === 1 ? 'hidden' : 'visible';
      nextButton.style.display = step === steps.length ? 'none' : 'inline-flex';
      submitButton.style.display = step === steps.length ? 'inline-flex' : 'none';
    };

    const syncModeFields = () => {
      const mode = modeSelect.value;
      if (mode === 'dynamic') {
        typeSelect.value = 'url';
      }
      typeSelect.disabled = mode === 'dynamic';
      previewMode.textContent = mode.charAt(0).toUpperCase() + mode.slice(1);
      dynamicFields.forEach((field) => {
        field.style.display = mode === 'dynamic' ? '' : 'none';
      });
      typedBlocks.forEach((block) => {
        const visible = mode === 'static' && block.getAttribute('data-static-type') === typeSelect.value;
        block.style.display = visible ? '' : 'none';
      });
    };

    const currentStepValid = () => {
      const step = steps.find((panel) => Number(panel.dataset.step) === activeStep);
      if (!step) {
        return true;
      }
      for (const field of step.querySelectorAll('input, select, textarea')) {
        if (field.disabled || field.offsetParent === null) {
          continue;
        }
        if (!field.checkValidity()) {
          field.reportValidity();
          field.classList.add('is-invalid');
          return false;
        }
      }
      return true;
    };

    const fetchPreview = async () => {
      const formData = new FormData(qrForm);
      try {
        const response = await fetch(previewEndpoint, {
          method: 'POST',
          headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
          },
          body: formData,
        });
        const payload = await response.json();
        if (!payload.success || !payload.data.preview) {
          return;
        }
        const preview = payload.data.preview;
        if (preview.preview_png_url) {
          previewImage.src = `${preview.preview_png_url}?v=${Date.now()}`;
        }
        previewShort.textContent = preview.short_url || preview.payload || 'Preview unavailable';
        previewDestination.textContent = preview.destination_url || preview.payload || 'Waiting for input';
        previewVerification.textContent = preview.verification_url || 'Disabled';
      } catch (error) {
        console.error(error);
      }
    };

    const queuePreview = () => {
      clearTimeout(previewTimer);
      previewTimer = setTimeout(fetchPreview, 350);
    };

    modeSelect.addEventListener('change', () => {
      syncModeFields();
      queuePreview();
    });

    typeSelect.addEventListener('change', () => {
      syncModeFields();
      queuePreview();
    });

    tabs.forEach((tab) => {
      tab.addEventListener('click', () => {
        const target = Number(tab.dataset.stepTarget);
        if (target <= activeStep || currentStepValid()) {
          setStep(target);
        }
      });
    });

    prevButton.addEventListener('click', () => setStep(Math.max(1, activeStep - 1)));
    nextButton.addEventListener('click', () => {
      if (currentStepValid()) {
        setStep(Math.min(steps.length, activeStep + 1));
      }
    });

    qrForm.querySelectorAll('input, select, textarea').forEach((field) => {
      field.addEventListener('input', () => {
        field.classList.remove('is-invalid');
        queuePreview();
      });
      field.addEventListener('change', queuePreview);
    });

    syncModeFields();
    setStep(1);
    queuePreview();
  }

  const defaultChartOptions = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
      legend: {
        labels: {
          color: body.classList.contains('theme-dark') ? '#cbd5e1' : '#334155',
          usePointStyle: true,
        },
      },
    },
    scales: {
      x: {
        ticks: { color: body.classList.contains('theme-dark') ? '#94a3b8' : '#64748b' },
        grid: { color: 'rgba(148, 163, 184, 0.12)' },
      },
      y: {
        ticks: { color: body.classList.contains('theme-dark') ? '#94a3b8' : '#64748b', precision: 0 },
        grid: { color: 'rgba(148, 163, 184, 0.12)' },
      },
    },
  };

  document.querySelectorAll('[data-chart]').forEach((canvas) => {
    const config = JSON.parse(canvas.getAttribute('data-chart'));
    const context = canvas.getContext('2d');
    const options = JSON.parse(JSON.stringify(defaultChartOptions));
    if (config.type === 'doughnut') {
      delete options.scales;
    }
    new Chart(context, {
      type: config.type,
      data: {
        labels: config.labels,
        datasets: config.datasets,
      },
      options,
    });
  });
});
