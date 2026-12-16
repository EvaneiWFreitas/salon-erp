/* Studio Bella - scripts globais do painel e site */
(function () {
    'use strict';

    const csrfMeta = document.querySelector('meta[name="csrf-token"]');
    const csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';

    const Salon = {
        csrfToken,
        async request(url, options = {}) {
            const headers = Object.assign(
                { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-Token': csrfToken },
                options.headers || {}
            );
            if (options.body && !(options.body instanceof FormData)) {
                headers['Content-Type'] = 'application/x-www-form-urlencoded';
            }
            const response = await fetch(url, Object.assign({}, options, { headers }));
            const data = await response.json().catch(() => ({ ok: false, message: 'Resposta invalida do servidor.' }));
            if (response.status === 419) {
                await Salon.alert('Sessao expirada', 'Atualize a pagina e tente novamente.', 'warning');
            }
            return { ok: response.ok, status: response.status, data };
        },
        async alert(title, text, icon = 'info') {
            if (window.Swal) {
                return Swal.fire({ title, text, icon, confirmButtonColor: '#7028d8' });
            }
            window.alert(title + '\n' + text);
        },
        toast(icon, title) {
            if (window.Swal) {
                Swal.fire({ toast: true, position: 'top-end', icon, title, showConfirmButton: false, timer: 2600, timerProgressBar: true });
            }
        },
        money(value) {
            return 'R$ ' + (Number(value) || 0).toFixed(2).replace('.', ',');
        }
    };
    window.Salon = Salon;

    document.addEventListener('DOMContentLoaded', function () {
        // Sidebar mobile
        const body = document.body;
        const toggle = document.querySelector('[data-sidebar-toggle]');
        if (toggle) {
            toggle.addEventListener('click', () => body.classList.toggle('sidebar-open'));
        }
        const backdrop = document.querySelector('.sidebar-backdrop');
        if (backdrop) {
            backdrop.addEventListener('click', () => body.classList.remove('sidebar-open'));
        }

        // Confirmacao de exclusao/acoes sensiveis
        document.querySelectorAll('form[data-confirm]').forEach((form) => {
            form.addEventListener('submit', function (event) {
                if (form.dataset.confirmed === '1') return;
                event.preventDefault();
                const message = form.getAttribute('data-confirm') || 'Confirma esta acao?';
                if (window.Swal) {
                    Swal.fire({
                        title: 'Confirmar',
                        text: message,
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonText: 'Sim, continuar',
                        cancelButtonText: 'Cancelar',
                        confirmButtonColor: '#dc2626'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            form.dataset.confirmed = '1';
                            form.submit();
                        }
                    });
                } else if (window.confirm(message)) {
                    form.dataset.confirmed = '1';
                    form.submit();
                }
            });
        });

        // DataTables
        if (window.jQuery && jQuery.fn && jQuery.fn.dataTable) {
            jQuery('table[data-table]').each(function () {
                const $table = jQuery(this);
                if (!jQuery.fn.dataTable.isDataTable(this)) {
                    $table.DataTable({
                        pageLength: 25,
                        order: [],
                        language: {
                            search: 'Buscar:',
                            lengthMenu: 'Mostrar _MENU_ registros',
                            info: 'Mostrando _START_ a _END_ de _TOTAL_ registros',
                            infoEmpty: 'Nenhum registro',
                            zeroRecords: 'Nenhum registro encontrado',
                            paginate: { previous: 'Anterior', next: 'Proximo' }
                        }
                    });
                }
            });
        }

        // Tooltips
        if (window.bootstrap) {
            document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((el) => new bootstrap.Tooltip(el));
        }

        // Impressao
        document.querySelectorAll('[data-print]').forEach((btn) => {
            btn.addEventListener('click', () => window.print());
        });

        // Copiar (cupons, codigos)
        document.querySelectorAll('[data-copy]').forEach((btn) => {
            btn.addEventListener('click', async () => {
                try {
                    await navigator.clipboard.writeText(btn.getAttribute('data-copy'));
                    Salon.toast('success', 'Copiado!');
                } catch (e) {
                    Salon.alert('Nao foi possivel copiar', 'Copie manualmente o codigo.', 'warning');
                }
            });
        });

        // Lightbox da galeria
        const lightbox = document.querySelector('[data-lightbox-root]');
        if (lightbox) {
            const lightboxImg = lightbox.querySelector('[data-lightbox-img]');
            const lightboxCaption = lightbox.querySelector('[data-lightbox-caption]');
            const lightboxCount = lightbox.querySelector('[data-lightbox-count]');
            const items = Array.from(document.querySelectorAll('[data-lightbox]'));
            let current = 0;

            const render = (index) => {
                current = (index + items.length) % items.length;
                const item = items[current];
                const caption = item.getAttribute('data-lightbox-caption') || '';
                lightboxImg.src = item.getAttribute('href');
                lightboxImg.alt = caption || 'Imagem da galeria';
                lightboxCaption.textContent = caption;
                lightboxCaption.hidden = caption === '';
                lightboxCount.textContent = (current + 1) + ' / ' + items.length;
            };
            const open = (index) => {
                render(index);
                lightbox.classList.add('open');
                lightbox.setAttribute('aria-hidden', 'false');
                document.body.style.overflow = 'hidden';
                lightbox.querySelector('[data-lightbox-close]').focus();
            };
            const close = () => {
                lightbox.classList.remove('open');
                lightbox.setAttribute('aria-hidden', 'true');
                document.body.style.overflow = '';
                if (items[current]) items[current].focus();
            };

            items.forEach((item, index) => {
                item.addEventListener('click', (event) => {
                    event.preventDefault();
                    open(index);
                });
            });

            lightbox.addEventListener('click', (event) => {
                if (event.target.closest('[data-lightbox-close]') || event.target === lightbox) {
                    close();
                } else if (event.target.closest('[data-lightbox-prev]')) {
                    render(current - 1);
                } else if (event.target.closest('[data-lightbox-next]')) {
                    render(current + 1);
                }
            });

            document.addEventListener('keydown', (event) => {
                if (!lightbox.classList.contains('open')) return;
                if (event.key === 'Escape') {
                    close();
                } else if (event.key === 'ArrowLeft') {
                    render(current - 1);
                } else if (event.key === 'ArrowRight') {
                    render(current + 1);
                }
            });
        }

        // Fundo do hero: alterna as imagens de fundo quando ha mais de uma
        const heroBg = document.querySelector('[data-hero-bg]');
        if (heroBg) {
            const slides = Array.from(heroBg.querySelectorAll('.hero-bg-slide'));
            if (slides.length > 1) {
                let index = 0;
                window.setInterval(() => {
                    slides[index].classList.remove('active');
                    index = (index + 1) % slides.length;
                    slides[index].classList.add('active');
                }, 6000);
            }
        }

        // Atualiza resumo de vendas no PDV
        const vendaForm = document.querySelector('[data-venda-form]');
        if (vendaForm) {
            const refresh = () => {
                let subtotal = 0;
                vendaForm.querySelectorAll('[data-item-row]').forEach((row) => {
                    const preco = parseFloat(row.dataset.preco || '0');
                    const qtdInput = row.querySelector('input[name="quantidade[]"]');
                    const qtd = parseInt(qtdInput ? qtdInput.value : '0', 10) || 0;
                    const line = preco * qtd;
                    const lineEl = row.querySelector('[data-line-total]');
                    if (lineEl) lineEl.textContent = Salon.money(line);
                    subtotal += line;
                });
                const descontoInput = vendaForm.querySelector('input[name="desconto"]');
                const desconto = parseFloat((descontoInput ? descontoInput.value : '0').replace(',', '.')) || 0;
                const total = Math.max(0, subtotal - desconto);
                const setText = (sel, value) => {
                    const el = vendaForm.querySelector(sel);
                    if (el) el.textContent = Salon.money(value);
                };
                setText('[data-subtotal]', subtotal);
                setText('[data-total]', total);
            };
            vendaForm.addEventListener('input', refresh);
            vendaForm.querySelectorAll('[data-remove-item]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    btn.closest('[data-item-row]').remove();
                    refresh();
                });
            });
        }
    });
})();
