(function () {
    const context = window.AppContext || {};

    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((element) => {
        new bootstrap.Tooltip(element, {
            trigger: "hover focus",
        });
    });

    const playTone = (preset) => {
        const AudioContextClass = window.AudioContext || window.webkitAudioContext;
        if (!AudioContextClass) {
            return;
        }

        const tones = {
            success: [
                { frequency: 660, duration: 0.1, delay: 0.0 },
                { frequency: 880, duration: 0.14, delay: 0.12 },
            ],
            error: [
                { frequency: 220, duration: 0.16, delay: 0.0 },
                { frequency: 180, duration: 0.16, delay: 0.18 },
            ],
            pending: [
                { frequency: 520, duration: 0.08, delay: 0.0 },
                { frequency: 620, duration: 0.08, delay: 0.12 },
                { frequency: 520, duration: 0.08, delay: 0.24 },
            ],
        };

        const pattern = tones[preset];
        if (!pattern) {
            return;
        }

        const audioContext = new AudioContextClass();
        if (audioContext.state === "suspended") {
            audioContext.resume().catch(() => {});
        }

        const now = audioContext.currentTime;

        pattern.forEach((note) => {
            const oscillator = audioContext.createOscillator();
            const gain = audioContext.createGain();

            oscillator.type = "sine";
            oscillator.frequency.value = note.frequency;
            gain.gain.value = 0.0001;

            oscillator.connect(gain);
            gain.connect(audioContext.destination);

            const startAt = now + note.delay;
            const endAt = startAt + note.duration;

            gain.gain.exponentialRampToValueAtTime(0.08, startAt + 0.02);
            gain.gain.exponentialRampToValueAtTime(0.0001, endAt);
            oscillator.start(startAt);
            oscillator.stop(endAt);
        });

        const totalDuration = Math.max(...pattern.map((note) => note.delay + note.duration)) + 0.2;
        window.setTimeout(() => audioContext.close().catch(() => {}), totalDuration * 1000);
    };

    const fireToast = (flash) => {
        if (!window.Swal) {
            return;
        }

        const iconMap = {
            success: "success",
            danger: "error",
            warning: "warning",
            info: "info",
        };

        window.Swal.fire({
            toast: true,
            position: "top-end",
            showConfirmButton: false,
            timer: 3200,
            timerProgressBar: true,
            icon: iconMap[flash.type] || "info",
            title: flash.message,
            background: "#ffffff",
            color: "#10244b",
        });

        if (flash.meta && flash.meta.sound) {
            playTone(flash.meta.sound);
        }
    };

    (context.flashes || []).forEach((flash, index) => {
        window.setTimeout(() => fireToast(flash), index * 160);
    });

    if (context.notification && window.Swal) {
        const storageKey = "aeroticket-notification";
        const signature = `${context.notification.title}:${context.notification.text}`;

        if (window.sessionStorage.getItem(storageKey) !== signature) {
            window.sessionStorage.setItem(storageKey, signature);
            window.setTimeout(() => {
                window.Swal.fire({
                    icon: "info",
                    title: context.notification.title,
                    text: context.notification.text,
                    confirmButtonText: "Tutup",
                    confirmButtonColor: "#f97316",
                });

                if (context.notification.sound) {
                    playTone(context.notification.sound);
                }
            }, 350);
        }
    }

    const badgeClassForStatus = (status) => {
        switch ((status || "").toUpperCase()) {
            case "AVAILABLE":
            case "CONFIRMED":
                return "badge-soft-success";
            case "PENDING":
            case "PAYMENT_SUBMITTED":
            case "ORDERED":
                return "badge-soft-warning";
            case "CLOSED":
            case "REJECTED":
                return "badge-soft-danger";
            case "CANCELLED":
                return "badge-soft-dark";
            default:
                return "badge-soft-info";
        }
    };

    const ticketWorkspace = document.querySelector("[data-ticket-workspace]");
    if (ticketWorkspace) {
        const shell = ticketWorkspace.querySelector("[data-sidebar-shell]") || ticketWorkspace;
        const sidebar = ticketWorkspace.querySelector("[data-ticket-sidebar]");
        const editTriggers = ticketWorkspace.querySelectorAll("[data-ticket-edit-trigger]");
        const closeButtons = ticketWorkspace.querySelectorAll("[data-sidebar-close]");
        const ticketId = ticketWorkspace.querySelector("[data-ticket-form-ticket-id]");
        const eyebrow = ticketWorkspace.querySelector("[data-ticket-sidebar-eyebrow]");
        const title = ticketWorkspace.querySelector("[data-ticket-sidebar-title]");
        const summary = ticketWorkspace.querySelector("[data-ticket-sidebar-summary]");
        const summaryCode = ticketWorkspace.querySelector("[data-ticket-summary-code]");
        const summaryRoute = ticketWorkspace.querySelector("[data-ticket-summary-route]");
        const summaryStatus = ticketWorkspace.querySelector("[data-ticket-summary-status]");
        const inputs = {};

        ticketWorkspace.querySelectorAll("[data-ticket-input]").forEach((element) => {
            inputs[element.dataset.ticketInput] = element;
        });

        const clearSelection = () => {
            editTriggers.forEach((trigger) => {
                const row = trigger.closest("tr");
                row?.classList.remove("is-selected");
            });
        };

        const openTicketSidebar = (payload = {}, selectedRow = null) => {
            if (!sidebar || !ticketId) {
                return;
            }

            sidebar.hidden = false;
            shell.classList.add("is-sidebar-open");
            clearSelection();
            selectedRow?.classList.add("is-selected");

            ticketId.value = payload.ticketId || "";
            if (eyebrow) {
                eyebrow.textContent = "Edit tiket";
            }
            if (title) {
                title.textContent = "Perbarui data tiket";
            }
            if (summary) {
                summary.hidden = false;
            }
            if (summaryCode) {
                summaryCode.textContent = payload.flightCode || "-";
            }
            if (summaryRoute) {
                summaryRoute.textContent = payload.route || "-";
            }
            if (summaryStatus) {
                summaryStatus.className = `badge-soft ${badgeClassForStatus(payload.status)}`;
                summaryStatus.textContent = payload.status || "Draft";
            }
            if (inputs.flight_code) {
                inputs.flight_code.value = payload.flightCode || "";
            }
            if (inputs.airline_name) {
                inputs.airline_name.value = payload.airlineName || "";
            }
            if (inputs.origin_city) {
                inputs.origin_city.value = payload.originCity || "";
            }
            if (inputs.destination_city) {
                inputs.destination_city.value = payload.destinationCity || "";
            }
            if (inputs.departure_time) {
                inputs.departure_time.value = payload.departureTime || "";
            }
            if (inputs.arrival_time) {
                inputs.arrival_time.value = payload.arrivalTime || "";
            }
            if (inputs.seat_class) {
                inputs.seat_class.value = payload.seatClass || "";
            }
            if (inputs.price) {
                inputs.price.value = payload.price || "";
            }
            if (inputs.quota) {
                inputs.quota.value = payload.quota || "";
            }
        };

        const closeTicketSidebar = () => {
            if (!sidebar) {
                return;
            }

            sidebar.hidden = true;
            shell.classList.remove("is-sidebar-open");
            clearSelection();
        };

        editTriggers.forEach((trigger) => {
            trigger.addEventListener("click", () => {
                openTicketSidebar(
                    {
                        ticketId: trigger.dataset.ticketId,
                        flightCode: trigger.dataset.ticketFlightCode,
                        airlineName: trigger.dataset.ticketAirlineName,
                        originCity: trigger.dataset.ticketOriginCity,
                        destinationCity: trigger.dataset.ticketDestinationCity,
                        departureTime: trigger.dataset.ticketDepartureTime,
                        arrivalTime: trigger.dataset.ticketArrivalTime,
                        seatClass: trigger.dataset.ticketSeatClass,
                        price: trigger.dataset.ticketPrice,
                        quota: trigger.dataset.ticketQuota,
                        status: trigger.dataset.ticketStatus,
                        route: trigger.dataset.ticketRoute,
                    },
                    trigger.closest("tr"),
                );
            });
        });

        closeButtons.forEach((button) => {
            button.addEventListener("click", () => {
                closeTicketSidebar();
            });
        });
    }

    const confirmationWorkspace = document.querySelector("[data-confirmation-workspace]");
    if (confirmationWorkspace) {
        const shell = confirmationWorkspace.querySelector("[data-sidebar-shell]") || confirmationWorkspace;
        const sidebar = confirmationWorkspace.querySelector("[data-confirmation-sidebar]");
        const rows = confirmationWorkspace.querySelectorAll("[data-confirmation-row]");
        const closeButtons = confirmationWorkspace.querySelectorAll("[data-sidebar-close]");
        const confirmationId = confirmationWorkspace.querySelector("[data-confirmation-id]");
        const confirmationStatus = confirmationWorkspace.querySelector("[data-confirmation-status]");
        const confirmationNote = confirmationWorkspace.querySelector("[data-confirmation-note]");
        const proofLink = confirmationWorkspace.querySelector("[data-confirmation-proof]");
        const targets = {
            code: confirmationWorkspace.querySelector("[data-confirmation-code]"),
            customer: confirmationWorkspace.querySelector("[data-confirmation-customer]"),
            order: confirmationWorkspace.querySelector("[data-confirmation-order]"),
            route: confirmationWorkspace.querySelector("[data-confirmation-route]"),
            method: confirmationWorkspace.querySelector("[data-confirmation-method]"),
            amount: confirmationWorkspace.querySelector("[data-confirmation-amount]"),
            date: confirmationWorkspace.querySelector("[data-confirmation-date]"),
        };

        const clearSelectedRows = () => {
            rows.forEach((row) => row.classList.remove("is-selected"));
        };

        const openConfirmationSidebar = (row) => {
            if (!sidebar || !confirmationId) {
                return;
            }

            const sameSelection = confirmationId.value === (row.dataset.transactionId || "") && !sidebar.hidden;
            sidebar.hidden = false;
            shell.classList.add("is-sidebar-open");
            clearSelectedRows();
            row.classList.add("is-selected");

            confirmationId.value = row.dataset.transactionId || "";
            if (targets.code) {
                targets.code.textContent = row.dataset.transactionCode || "-";
            }
            if (targets.customer) {
                targets.customer.textContent = row.dataset.customerName || "-";
            }
            if (targets.order) {
                targets.order.textContent = row.dataset.orderCode || "-";
            }
            if (targets.route) {
                targets.route.textContent = row.dataset.route || "-";
            }
            if (targets.method) {
                targets.method.textContent = row.dataset.paymentMethod || "-";
            }
            if (targets.amount) {
                targets.amount.textContent = row.dataset.amount || "-";
            }
            if (targets.date) {
                targets.date.textContent = row.dataset.paymentDate || "-";
            }

            if (proofLink) {
                if (row.dataset.proofUrl) {
                    proofLink.hidden = false;
                    proofLink.href = row.dataset.proofUrl;
                } else {
                    proofLink.hidden = true;
                    proofLink.href = "#";
                }
            }

            if (!sameSelection) {
                if (confirmationStatus) {
                    confirmationStatus.value = "";
                }
                if (confirmationNote) {
                    confirmationNote.value = "";
                }
            }
        };

        const closeConfirmationSidebar = () => {
            if (!sidebar) {
                return;
            }

            sidebar.hidden = true;
            shell.classList.remove("is-sidebar-open");
            clearSelectedRows();
        };

        rows.forEach((row) => {
            row.addEventListener("click", (event) => {
                if (event.target.closest("a, button, input, select, textarea, form")) {
                    return;
                }

                openConfirmationSidebar(row);
            });

            row.addEventListener("keydown", (event) => {
                if (event.key !== "Enter" && event.key !== " ") {
                    return;
                }

                event.preventDefault();
                openConfirmationSidebar(row);
            });
        });

        closeButtons.forEach((button) => {
            button.addEventListener("click", () => {
                closeConfirmationSidebar();
            });
        });
    }

    document.querySelectorAll("[data-delete-ticket-form]").forEach((form) => {
        form.addEventListener("submit", (event) => {
            if (form.dataset.confirmed === "true") {
                return;
            }

            event.preventDefault();
            const ticketLabel = form.dataset.ticketLabel || "tiket ini";
            const fallbackMessage = `Hapus ${ticketLabel}? Tindakan ini hanya berhasil jika tiket belum dipakai order.`;

            if (!window.Swal) {
                if (window.confirm(fallbackMessage)) {
                    form.dataset.confirmed = "true";
                    form.submit();
                }
                return;
            }

            window.Swal.fire({
                icon: "warning",
                title: "Hapus tiket?",
                text: `${ticketLabel} akan dihapus jika belum dipakai order customer.`,
                showCancelButton: true,
                confirmButtonText: "Ya, hapus",
                cancelButtonText: "Batal",
                confirmButtonColor: "#dc2626",
                cancelButtonColor: "#64748b",
            }).then((result) => {
                if (!result.isConfirmed) {
                    return;
                }

                form.dataset.confirmed = "true";
                if (typeof form.requestSubmit === "function") {
                    form.requestSubmit();
                    return;
                }

                form.submit();
            });
        });
    });
})();
