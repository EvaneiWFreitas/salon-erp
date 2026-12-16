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
        hora: '',
        dataAutoSugerida: false
    };

    const el = (sel) => root.querySelector(sel);
    const els = (sel) => Array.from(root.querySelectorAll(sel));
    const STEPS = 4;

    function showStep(step) {
        state.step = step;
        if (step === 3) {
            ensureDataSelecionada();
        }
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
            rows.push(['Servico', state.servico.nome]);
            if (state.servico.duracao_minutos) rows.push(['Duracao', state.servico.duracao_minutos + ' min']);
            rows.push(['Valor', Salon.money(state.servico.preco)]);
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
        if (parts.length !== 3) return iso;
        const data = new Date(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2]));
        const semana = ['domingo', 'segunda-feira', 'terca-feira', 'quarta-feira', 'quinta-feira', 'sexta-feira', 'sabado'];
        const label = parts[2] + '/' + parts[1] + '/' + parts[0];
        return isNaN(data.getTime()) ? label : label + ' (' + semana[data.getDay()] + ')';
    }

    function localIso(date) {
        const ano = date.getFullYear();
        const mes = String(date.getMonth() + 1).padStart(2, '0');
        const dia = String(date.getDate()).padStart(2, '0');
        return ano + '-' + mes + '-' + dia;
    }

    function proximoDia(iso) {
        const partes = iso.split('-');
        const data = new Date(Number(partes[0]), Number(partes[1]) - 1, Number(partes[2]));
        data.setDate(data.getDate() + 1);
        return localIso(data);
    }

    function ensureDataSelecionada() {
        const input = el('input[name="data"]');
        if (!input || state.data) return;
        const amanha = new Date();
        amanha.setDate(amanha.getDate() + 1);
        state.data = localIso(amanha);
        state.dataAutoSugerida = true;
        input.value = state.data;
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

    const PERIODOS = [
        { nome: 'Manha', icone: 'bi-sunrise', de: 0, ate: 12 },
        { nome: 'Tarde', icone: 'bi-sun', de: 12, ate: 18 },
        { nome: 'Noite', icone: 'bi-moon-stars', de: 18, ate: 24 }
    ];

    function minutos(hora) {
        const partes = String(hora).split(':');
        return (Number(partes[0]) || 0) * 60 + (Number(partes[1]) || 0);
    }

    function slotsLoading(mensagem) {
        const panel = el('[data-slots]');
        if (!panel) return;
        const legend = el('[data-slot-legend]');
        if (legend) legend.textContent = '';
        panel.innerHTML = '<div class="slots-empty is-loading"><span class="spinner-border spinner-border-sm"></span><span>' + escapeHtml(mensagem) + '</span></div>';
    }

    function renderSlots(slots, motivo) {
        const panel = el('[data-slots]');
        const legend = el('[data-slot-legend]');
        if (!panel) return;
        if (!slots.length) {
            if (legend) legend.textContent = '';
            panel.innerHTML = '<div class="slots-empty"><i class="bi bi-calendar-x"></i><span>' + escapeHtml(motivo || 'Nenhum horario disponivel nesta data.') + '</span></div>';
            return;
        }
        const livres = slots.filter((s) => s.disponivel !== false);
        let html = '<div class="slots-summary">';
        html += '<span class="slots-count"><i class="bi bi-check2-circle"></i>' + livres.length + (livres.length === 1 ? ' horario livre' : ' horarios livres') + '</span>';
        if (livres.length < slots.length) {
            html += '<span class="slots-blocked-count"><i class="bi bi-lock"></i>' + (slots.length - livres.length) + ' indisponiveis</span>';
        }
        html += '</div>';

        PERIODOS.forEach((periodo) => {
            const doPeriodo = slots.filter((s) => {
                const min = minutos(s.hora);
                return min >= periodo.de * 60 && min < periodo.ate * 60;
            });
            if (!doPeriodo.length) return;
            html += '<div class="slot-group"><div class="slot-group-title"><i class="bi ' + periodo.icone + '"></i> ' + periodo.nome + '</div><div class="slot-grid">';
            doPeriodo.forEach((s) => {
                const livre = s.disponivel !== false;
                html += '<button type="button" class="slot' + (livre ? '' : ' disabled') + '" data-slot="' + s.hora + '"' +
                    (livre ? '' : ' disabled aria-disabled="true"') +
                    ' title="' + (livre ? 'Selecionar ' + s.hora : 'Horario indisponivel') + '">' +
                    '<span>' + s.hora + '</span>' +
                    (livre ? '' : '<i class="bi bi-lock"></i>') +
                    '</button>';
            });
            html += '</div></div>';
        });

        panel.innerHTML = html;
        if (legend) {
            legend.textContent = livres.length + (livres.length === 1 ? ' livre' : ' livres');
        }
        panel.querySelectorAll('.slot:not(.disabled)').forEach((slot) => {
            slot.addEventListener('click', () => {
                panel.querySelectorAll('.slot').forEach((s) => s.classList.remove('selected'));
                slot.classList.add('selected');
                state.hora = slot.dataset.slot;
                const summary = el('[data-summary]');
                if (summary) summary.innerHTML = buildSummary();
            });
        });
    }

    async function fetchSlots(data) {
        const body = new URLSearchParams({ servico_id: state.servicoId, profissional_id: state.profissionalId, data, _token: csrf });
        const response = await fetch(endpoints.horarios, {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-Token': csrf, 'Content-Type': 'application/x-www-form-urlencoded' },
            body
        });
        if (!response.ok) {
            throw new Error('HTTP ' + response.status);
        }
        return response.json();
    }

    function temHorarioLivre(resultado) {
        return (resultado.slots || []).some((s) => s.disponivel !== false);
    }

    async function loadSlots() {
        const panel = el('[data-slots]');
        if (!panel) return;
        if (!state.servicoId || !state.profissionalId || !state.data) {
            panel.innerHTML = '<div class="slots-empty"><i class="bi bi-info-circle"></i><span>Selecione o profissional e a data para ver os horarios.</span></div>';
            return;
        }
        const autoBusca = state.dataAutoSugerida;
        state.dataAutoSugerida = false;
        slotsLoading('Verificando disponibilidade...');
        try {
            let data = state.data;
            let resultado = await fetchSlots(data);
            let tentativas = 0;
            while (autoBusca && tentativas < 14 && !temHorarioLivre(resultado)) {
                data = proximoDia(data);
                tentativas++;
                resultado = await fetchSlots(data);
            }
            if (autoBusca && data !== state.data) {
                state.data = data;
                const input = el('input[name="data"]');
                if (input) input.value = data;
                const summary = el('[data-summary]');
                if (summary) summary.innerHTML = buildSummary();
            }
            renderSlots(resultado.slots || [], resultado.motivo || '');
        } catch (e) {
            panel.innerHTML = '<div class="slots-empty is-error"><i class="bi bi-exclamation-triangle"></i><span>Erro ao consultar horarios. Tente novamente.</span></div>';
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

    function onDataChange(event) {
        const valor = event.target.value;
        if (valor === state.data) return;
        state.data = valor;
        state.dataAutoSugerida = false;
        state.hora = '';
        const summary = el('[data-summary]');
        if (summary) summary.innerHTML = buildSummary();
        if (state.step === 3) loadSlots();
    }

    const dataInputEl = el('input[name="data"]');
    dataInputEl?.addEventListener('change', onDataChange);
    dataInputEl?.addEventListener('input', onDataChange);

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
    if (dataInputEl) {
        dataInputEl.min = localIso(hoje);
        dataInputEl.max = localIso(max);
    }

    loadCategorias();
    showStep(1);
})();
