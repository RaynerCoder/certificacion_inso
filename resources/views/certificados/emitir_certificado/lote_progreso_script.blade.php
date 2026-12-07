@once
    <style>
        .emision-lote-progreso[hidden] { display: none !important; }
        .emision-lote-progreso {
            position: fixed;
            inset: 0;
            z-index: 1400;
            display: grid;
            place-items: center;
            padding: 16px;
            background: rgb(15 23 42 / 58%);
        }
        .emision-lote-progreso__dialog {
            width: min(440px, 100%);
            padding: 28px 24px;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            background: #fff;
            box-shadow: 0 24px 70px rgb(15 23 42 / 28%);
            text-align: center;
        }
        .emision-lote-progreso__icono {
            display: grid;
            width: 48px;
            height: 48px;
            margin: 0 auto 14px;
            place-items: center;
            border-radius: 50%;
            background: #d1fae5;
            color: #059669;
            font-size: 22px;
        }
        .emision-lote-progreso__dialog h2 { margin: 0; color: #0f172a; font-size: 18px; font-weight: 800; }
        .emision-lote-progreso__dialog p { margin: 8px 0 18px; color: #475569; font-size: 14px; line-height: 1.5; }
        .emision-lote-progreso__barra {
            height: 8px;
            overflow: hidden;
            border-radius: 999px;
            background: #e2e8f0;
        }
        .emision-lote-progreso__barra span {
            display: block;
            width: 38%;
            height: 100%;
            border-radius: inherit;
            background: #059669;
            animation: emision-lote-avance 1.25s ease-in-out infinite;
        }
        @keyframes emision-lote-avance {
            from { transform: translateX(-110%); }
            to { transform: translateX(280%); }
        }
        @media (prefers-reduced-motion: reduce) {
            .emision-lote-progreso__barra span { animation-duration: 3s; }
        }
    </style>

    <script>
        (() => {
            // Delegación de eventos: también detecta el formulario cuando el modal lo carga por AJAX.
            if (window.emisionLoteProgresoInicializado) return;
            window.emisionLoteProgresoInicializado = true;

            document.addEventListener('submit', (evento) => {
                const formulario = evento.target.closest('form[data-emision-lote-form]');
                if (!formulario) return;

                // Evita que un doble clic envíe dos veces la misma emisión.
                if (formulario.dataset.emisionEnCurso === '1') {
                    evento.preventDefault();
                    return;
                }

                formulario.dataset.emisionEnCurso = '1';
                formulario.setAttribute('aria-busy', 'true');

                const contenedor = formulario.closest('[data-emision-lote-contenedor]');
                const progreso = contenedor?.querySelector('[data-emision-lote-progreso]');
                if (progreso) {
                    progreso.hidden = false;
                    progreso.querySelector('[role="dialog"]')?.focus({ preventScroll: true });
                }

                // Desactiva acciones secundarias y cambia el botón para comunicar el estado.
                formulario.querySelectorAll('button').forEach((boton) => {
                    boton.disabled = true;
                    boton.classList.add('cursor-not-allowed', 'opacity-70');
                });

                const botonEnviar = formulario.querySelector('[data-emision-lote-submit]');
                if (botonEnviar) {
                    botonEnviar.innerHTML = '<i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i> Emitiendo…';
                }

                document.body.style.overflow = 'hidden';
            });
        })();
    </script>
@endonce
