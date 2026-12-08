/**
 * Accesibilidad transversal de Volaré.
 *
 * - Refleja la clase de Bootstrap .is-invalid en el atributo aria-invalid,
 *   para que los lectores de pantalla anuncien los campos con error.
 * - Al enviar un formulario con errores, mueve el foco al primer campo inválido.
 *
 * Se carga con defer desde los headers, así funciona en todas las páginas.
 */
(function () {
    "use strict";

    function sincronizarEstado(campo) {
        if (!campo || !campo.classList) return;

        if (campo.classList.contains("is-invalid")) {
            campo.setAttribute("aria-invalid", "true");
        } else {
            campo.removeAttribute("aria-invalid");
        }
    }

    function observarCampos() {
        var campos = document.querySelectorAll("input, select, textarea");
        if (!campos.length) return;

        var observador = new MutationObserver(function (mutaciones) {
            mutaciones.forEach(function (mutacion) {
                sincronizarEstado(mutacion.target);
            });
        });

        campos.forEach(function (campo) {
            observador.observe(campo, { attributes: true, attributeFilter: ["class"] });
            sincronizarEstado(campo);
        });
    }

    function enfocarPrimerError() {
        document.querySelectorAll("form").forEach(function (form) {
            form.addEventListener("submit", function () {
                window.setTimeout(function () {
                    var invalido = form.querySelector(".is-invalid, [aria-invalid='true']");
                    if (invalido) {
                        invalido.focus();
                    }
                }, 0);
            });
        });
    }
    
    // Los enlaces de paginación muestran solo "«", "‹", "1"...: se les da un
    // nombre que tenga sentido al escucharlo con un lector de pantalla.
    function etiquetarPaginacion() {
        var nombres = { "«": "Primera página", "‹": "Página anterior", "›": "Página siguiente", "»": "Última página" };

        document.querySelectorAll(".pagination .page-link").forEach(function (enlace) {
            var texto = enlace.textContent.trim();
            var item = enlace.closest(".page-item");

            if (!enlace.hasAttribute("aria-label")) {
                if (nombres[texto]) {
                    enlace.setAttribute("aria-label", nombres[texto]);
                } else if (/^\d+$/.test(texto)) {
                    enlace.setAttribute("aria-label", "Página " + texto);
                }
            }

            if ((item && item.classList.contains("active")) || enlace.classList.contains("active-pag")) {
                enlace.setAttribute("aria-current", "page");
            }

            if (item && item.classList.contains("disabled")) {
                enlace.setAttribute("aria-disabled", "true");
                enlace.setAttribute("tabindex", "-1");
            }
        });
    }

    // En los listados del panel la fila se despliega con un clic, algo que el
    // teclado no puede hacer. Se agrega en la primera celda un botón que hace lo
    // mismo y anuncia si el detalle está abierto (como en los listados del CEO).
    function filasDesplegables() {
        document.querySelectorAll("tr.fila-tabla[data-id]").forEach(function (fila) {
            var detalle = document.getElementById("detalle-" + fila.dataset.id);
            var celda = fila.cells[0];
            if (!detalle || !celda || fila.querySelector(".btn-desplegar-fila, [aria-controls='" + detalle.id + "']")) {
                return;
            }

            // Se usa el nombre que la fila ya guarda para sus botones (aerolínea, usuario,
            // novedad...); si no hay, la primera línea de texto de la celda.
            var conNombre = fila.querySelector("[data-nombre], [data-titulo]");
            var lineas = celda.innerText.split("\n").map(function (t) { return t.trim(); }).filter(function (t) { return t.length > 3; });
            var nombre = (conNombre ? (conNombre.dataset.nombre || conNombre.dataset.titulo) : (lineas[0] || celda.innerText)).replace(/\s+/g, " ").trim();
            var boton = document.createElement("button");
            boton.type = "button";
            boton.className = "btn-desplegar-fila";
            boton.setAttribute("aria-controls", detalle.id);
            boton.setAttribute("aria-label", "Mostrar detalles de " + nombre);

            var sincronizar = function () {
                boton.setAttribute("aria-expanded", detalle.classList.contains("d-none") ? "false" : "true");
            };
            sincronizar();
            new MutationObserver(sincronizar).observe(detalle, { attributes: true, attributeFilter: ["class"] });

            boton.addEventListener("click", function (e) {
                // La fila ya sabe abrir y cerrar su detalle: se le delega el clic.
                e.stopPropagation();
                fila.click();
            });

            // El botón cubre la primera celda sin ocupar lugar: el diseño no cambia
            // y con el teclado se ve el contorno de foco sobre esa celda.
            celda.classList.add("celda-desplegable");
            celda.insertBefore(boton, celda.firstChild);
        });
    }

    // Pestañas (role="tab"): con las flechas se pasa de una a otra y Tab entra
    // solo en la activa, como indica el patrón de pestañas de WAI-ARIA.
    function pestanasConTeclado() {
        var grupos = new Set();
        document.querySelectorAll('[role="tab"]').forEach(function (tab) {
            grupos.add(tab.closest('[role="tablist"]') || tab.parentElement);
        });

        grupos.forEach(function (grupo) {
            if (grupo.dataset.pestanasTeclado === "1") {
                return;
            }
            grupo.dataset.pestanasTeclado = "1";

            var pestanas = function () {
                return Array.prototype.slice.call(grupo.querySelectorAll('[role="tab"]'));
            };
            var actualizarTabindex = function () {
                pestanas().forEach(function (tab) {
                    tab.setAttribute("tabindex", tab.getAttribute("aria-selected") === "true" ? "0" : "-1");
                });
            };
            actualizarTabindex();

            grupo.addEventListener("click", function () {
                window.setTimeout(actualizarTabindex, 0);
            });

            grupo.addEventListener("keydown", function (e) {
                var lista = pestanas();
                var actual = lista.indexOf(document.activeElement);
                if (actual === -1) {
                    return;
                }

                var destino = null;
                if (e.key === "ArrowRight" || e.key === "ArrowDown") destino = (actual + 1) % lista.length;
                if (e.key === "ArrowLeft" || e.key === "ArrowUp") destino = (actual - 1 + lista.length) % lista.length;
                if (e.key === "Home") destino = 0;
                if (e.key === "End") destino = lista.length - 1;
                if (destino === null) {
                    return;
                }

                e.preventDefault();
                lista[destino].focus();
                lista[destino].click();
            });
        });
    }

    // Los modales que se abren desde JavaScript (no con data-bs-toggle) no saben
    // a qué elemento devolver el foco al cerrarse: se recuerda el que lo abrió.
    function focoAlCerrarModales() {
        var origen = null;
        document.addEventListener("show.bs.modal", function (e) {
            var activo = document.activeElement;
            origen = e.relatedTarget || (activo && activo !== document.body && !activo.closest(".modal") ? activo : null);
        });
        document.addEventListener("hidden.bs.modal", function () {
            if (origen && document.contains(origen) && (document.activeElement === document.body || !document.activeElement)) {
                origen.focus();
            }
            origen = null;
        });
    }

    function iniciar() {
        observarCampos();
        enfocarPrimerError();
        etiquetarPaginacion();
        filasDesplegables();
        pestanasConTeclado();
        focoAlCerrarModales();

        // Algunos listados reemplazan la tabla sin recargar la página.
        var pendiente = null;
        new MutationObserver(function () {
            window.clearTimeout(pendiente);
            pendiente = window.setTimeout(function () {
                etiquetarPaginacion();
                filasDesplegables();
            }, 50);
        }).observe(document.body, { childList: true, subtree: true });
    }

    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", iniciar);
    } else {
        iniciar();
    }
})();
