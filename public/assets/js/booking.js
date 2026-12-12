/* Studio Bella - assistente de agendamento online */
(function () {
    'use strict';

    const root = document.getElementById('booking-app');
    if (!root) return;

    const tokenMeta = document.querySelector('meta[name="csrf-token"]');
    const csrf = tokenMeta ? tokenMeta.getAttribute('content') : '';
    const endpoints = {
        categorias: root.dataset.categorias,
        servicos: root.dataset.servicos,
        profissionais: root.dataset.profissionais,
        horarios: root.dataset.horarios,
        store: root.dataset.store
    };

    const state = {
        step: 1,
        categoriaId: 0,
        servicoId: 0,
        servico: null,
        profissionalId: 0,
        profissional: null,
        data: '',
        hora: ''
    };

    const el = (sel) => root.querySelector(sel);
    const els = (sel) => Array.from(root.querySelectorAll(sel));
    const STEPS = 4;

    function showStep(step) {
        state.step = step;
        els('[data-pane]').forEach((pane) => {
            pane.classList.toggle('active', Number(pane.dataset.pane) === step);
        });
        els('[data-step]').forEach((item) => {
            const n = Number(item.dataset.step);
            item.classList.toggle('active', n === step);
            item.classList.toggle('done', n < step);
        });
        const summary = el('[data-summary]');
        if (summary) {
            summary.innerHTML = buildSummary();
        }
        updateNav();
        if (step === 3) {
            loadSlots();
        }
        if (step === 4) {
            fillReview();
        }
    }

    function updateNav() {
        const back = el('[data-back]');
        const next = el('[data-next]');
        if (back) back.style.visibility = state.step === 1 ? 'hidden' : 'visible';
        if (next) {
            next.style.display = state.step < STEPS ? 'inline-flex' : 'none';
        }
        const submit = el('[data-submit]');
        if (submit) submit.style.display = state.step === STEPS ? 'inline-flex' : 'none';
    }

    function buildSummary() {
        const rows = [];
        if (state.servico) {
            rows.push(['Servico', state.servico.nome + ' - ' + Salon.money(state.servico.preco)]);
        }
        if (state.profissional) rows.push(['Profissional', state.profissional.nome]);
        if (state.data) rows.push(['Data', formatDate(state.data)]);
        if (state.hora) rows.push(['Horario', state.hora]);
        if (!rows.length) {
            return '<div class="text-muted-2">Selecione servico, profissional, data e horario.</div>';
        }
        return rows.map((r) => '<div class="row-line"><span>' + r[0] + '</span><span>' + escapeHtml(r[1]) + '</span></div>').join('');
    }

    function fillReview() {
        const box = el('[data-review]');
        if (!box) return;
        const nome = (el('input[name="nome"]') || {}).value || '';
        box.innerHTML = buildSummary() + (nome ? '<div class="row-line"><span>Cliente</span><span>' + escapeHtml(nome) + '</span></div>' : '');
    }

    function escapeHtml(value) {
        return String(value).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    }

    function formatDate(iso) {
        if (!iso) return '';
        const parts = iso.split('-');
        return parts.length === 3 ? parts[2] + '/' + parts[1] + '/' + parts[0] : iso;
    }

    async function loadCategorias() {
        const select = el('select[name="categoria_id"]');
        try {
            const response = await fetch(endpoints.categorias, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            const data = await response.json();
            const categorias = (data.categorias || []);
            if (select) {
                select.innerHTML = '<option value="">Todas as categorias</option>' + categorias.map((c) =>
                    '<option value="' + c.id + '">' + escapeHtml(c.nome) + ' (' + c.total_servicos + ')</option>'
                ).join('');
            }
            renderServicos([]);
            loadServicos();
        } catch (e) {
            Salon.toast('error', 'Nao foi possivel carregar as categorias.');
        }
    }

    async function loadServicos() {
        const url = new URL(endpoints.servicos, window.location.origin);
        if (state.categoriaId > 0) url.searchParams.set('categoria_id', state.categoriaId);
        try {
            const response = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            const data = await response.json();
            renderServicos(data.servicos || []);
        } catch (e) {
            Salon.toast('error', 'Nao foi possivel carregar os servicos.');
        }
    }

    function renderServicos(servicos) {
        const grid = el('[data-servicos-grid]');
        if (!grid) return;
        if (!servicos.length) {
            grid.innerHTML = '<div class="empty-state w-100"><i class="bi bi-stars"></i>Nenhum servico encontrado nesta categoria.</div>';
            return;
        }
        grid.innerHTML = servicos.map((s) =>
            '<label class="choice" data-servico="' + s.id + '">' +
            '<input type="radio" name="servico_choice" value="' + s.id + '">' +
            '<strong>' + escapeHtml(s.nome) + '</strong>' +
            '<small>' + escapeHtml(s.categoria_nome || '') + ' - ' + s.duracao_minutos + ' min</small>' +
            '<span class="choice-price">' + Salon.money(s.preco) + '</span>' +
            '</label>'
        ).join('');

        grid.querySelectorAll('[data-servico]').forEach((card) => {
            card.addEventListener('click', () => {
                grid.querySelectorAll('.choice').forEach((c) => c.classList.remove('selected'));
                card.classList.add('selected');
                card.querySelector('input').checked = true;
                const servico = servicos.find((s) => String(s.id) === card.dataset.servico);
                state.servicoId = Number(card.dataset.servico);
                state.servico = servico || null;
                state.profissionalId = 0;
                state.profissional = null;
                state.hora = '';
                loadProfissionais();
                const summary = el('[data-summary]');
                if (summary) summary.innerHTML = buildSummary();
            });
        });
    }

    async function loadProfissionais() {
        const grid = el('[data-profissionais-grid]');
        if (!grid) return;
        grid.innerHTML = '<div class="text-muted-2 p-3">Carregando profissionais...</div>';
        const url = new URL(endpoints.profissionais, window.location.origin);
        url.searchParams.set('servico_id', state.servicoId);
        try {
            const response = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            const data = await response.json();
            const profissionais = data.profissionais || [];
            if (!profissionais.length) {
                grid.innerHTML = '<div class="empty-state w-100"><i class="bi bi-person-x"></i>Nenhum profissional disponivel para este servico.</div>';
                return;
            }
            grid.innerHTML = profissionais.map((p) =>
                '<label class="choice" data-profissional="' + p.id + '">' +
                '<input type="radio" name="profissional_choice" value="' + p.id + '">' +
                '<strong>' + escapeHtml(p.nome) + '</strong>' +
                '<small>' + escapeHtml(p.especialidades || 'Profissional') + '</small>' +
                '</label>'
            ).join('');
            grid.querySelectorAll('[data-profissional]').forEach((card) => {
                card.addEventListener('click', () => {
                    grid.querySelectorAll('.choice').forEach((c) => c.classList.remove('selected'));
                    card.classList.add('selected');
                    card.querySelector('input').checked = true;
                    state.profissionalId = Number(card.dataset.profissional);
                    state.profissional = profissionais.find((p) => String(p.id) === card.dataset.profissional) || null;
                    state.hora = '';
                    const summary = el('[data-summary]');
                    if (summary) summary.innerHTML = buildSummary();
                });
            });
        } catch (e) {
            grid.innerHTML = '<div class="text-danger p-3">Erro ao carregar profissionais.</div>';
        }
    }

    async function loadSlots() {
        const grid = el('[data-slots]');
        if (!grid) return;
        if (!state.servicoId || !state.profissionalId || !state.data) {
            grid.innerHTML = '<div class="text-muted-2">Selecione o profissional e a data para ver os horarios.</div>';
            return;
        }
        grid.innerHTML = '<div class="text-muted-2">Verificando disponibilidade...</div>';
        const body = new URLSearchParams({ servico_id: state.servicoId, profissional_id: state.profissionalId, data: state.data, _token: csrf });
        try {
            const response = await fetch(endpoints.horarios, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-Token': csrf, 'Content-Type': 'application/x-www-form-urlencoded' },
                body
            });
            const data = await response.json();
            const slots = data.slots || [];
            if (!slots.length) {
                grid.innerHTML = '<div class="empty-state w-100"><i class="bi bi-calendar-x"></i>' + escapeHtml(data.motivo || 'Nenhum horario disponivel nesta data.') + '</div>';
                return;
            }
            grid.innerHTML = slots.map((s) =>
                '<div class="slot ' + (s.disponivel === false ? 'disabled' : '') + '" data-slot="' + s.hora + '">' + s.hora + '</div>'
            ).join('');
            grid.querySelectorAll('.slot:not(.disabled)').forEach((slot) => {
                slot.addEventListener('click', () => {
                    grid.querySelectorAll('.slot').forEach((s) => s.classList.remove('selected'));
                    slot.classList.add('selected');
                    state.hora = slot.dataset.slot;
                    const summary = el('[data-summary]');
                    if (summary) summary.innerHTML = buildSummary();
                });
            });
        } catch (e) {
            grid.innerHTML = '<div class="text-danger">Erro ao consultar horarios. Tente novamente.</div>';
        }
    }

    function validateStep(step) {
        if (step === 1 && !state.servicoId) {
            Salon.toast('warning', 'Escolha um servico para continuar.');
            return false;
        }
        if (step === 2 && !state.profissionalId) {
            Salon.toast('warning', 'Escolha um profissional para continuar.');
            return false;
        }
        if (step === 3) {
            if (!state.data) {
                Salon.toast('warning', 'Escolha a data do atendimento.');
                return false;
            }
            if (!state.hora) {
                Salon.toast('warning', 'Escolha um horario disponivel.');
                return false;
            }
        }
        return true;
    }

    // Eventos de navegacao
    el('[data-next]')?.addEventListener('click', () => {
        if (!validateStep(state.step)) return;
        showStep(Math.min(STEPS, state.step + 1));
    });
    el('[data-back]')?.addEventListener('click', () => showStep(Math.max(1, state.step - 1)));

    el('select[name="categoria_id"]')?.addEventListener('change', (event) => {
        state.categoriaId = Number(event.target.value) || 0;
        state.servicoId = 0;
        state.servico = null;
        state.profissionalId = 0;
        state.profissional = null;
        loadServicos();
    });

    el('input[name="data"]')?.addEventListener('change', (event) => {
        state.data = event.target.value;
        state.hora = '';
        const summary = el('[data-summary]');
        if (summary) summary.innerHTML = buildSummary();
    });

    el('form[data-booking-form]')?.addEventListener('submit', async function (event) {
        event.preventDefault();
        if (!validateStep(3)) {
            showStep(3);
            return;
        }
        const form = event.target;
        const data = new FormData(form);
        data.set('servico_id', state.servicoId);
        data.set('profissional_id', state.profissionalId);
        data.set('data', state.data);
        data.set('hora_inicio', state.hora);

        const submitBtn = el('[data-submit]');
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Enviando...';
        }

        try {
            const response = await fetch(endpoints.store, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-Token': csrf },
                body: data
            });
            const result = await response.json();
            if (result.ok) {
                if (window.Swal) {
                    await Swal.fire({ title: 'Agendamento confirmado!', text: 'Seu codigo: ' + result.codigo, icon: 'success', confirmButtonColor: '#7028d8' });
                }
                window.location.href = result.redirect;
                return;
            }
            Salon.alert('Nao foi possivel agendar', result.message || 'Tente novamente.', 'error');
        } catch (e) {
            Salon.alert('Erro de conexao', 'Verifique sua internet e tente novamente.', 'error');
        } finally {
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="bi bi-check2-circle me-1"></i> Confirmar agendamento';
            }
        }
    });

    // Inicializacao
    const hoje = new Date();
    const max = new Date();
    max.setDate(max.getDate() + 60);
    const dataInput = el('input[name="data"]');
    if (dataInput) {
        dataInput.min = hoje.toISOString().slice(0, 10);
        dataInput.max = max.toISOString().slice(0, 10);
    }

    loadCategorias();
    showStep(1);
})();
