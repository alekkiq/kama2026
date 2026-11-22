import { __ } from "@wordpress/i18n";

function initCalendars() {
    document.querySelectorAll("[data-calendar]").forEach((calendar) => {
        const agenda = calendar.querySelector("[data-calendar-agenda]");
        const calendarContent = calendar.querySelector("[data-calendar-content]");
        // const monthSelect = calendar.querySelector("[data-calendar-month]");
        const prevButton = calendar.querySelector("[data-calendar-prev]");
        const nextButton = calendar.querySelector("[data-calendar-next]");

        if (!agenda || !calendarContent) return;

        // Keep the agenda's maximum height in sync with the calendar grid
        function updateAgendaHeight() {
            const height = calendar.getBoundingClientRect().height;

            agenda.style.setProperty("--calendar-height", `${height}px`);
        }

        const agendaHeightObserver = new ResizeObserver(updateAgendaHeight);

        agendaHeightObserver.observe(calendarContent);
        updateAgendaHeight();

        let selectedDate = calendar.querySelector(
            ".calendar-day.is-selected"
        )?.dataset.date;

        let currentMonth = calendarContent.querySelector(
            "[data-calendar-month]"
        )?.dataset.calendarMonth;
        let requestId = 0;
        let isBusy = false;

        function updateNavigationButtons() {
            if (prevButton) {
                prevButton.disabled = isBusy || !prevButton.dataset.month;
            }

            if (nextButton) {
                nextButton.disabled = isBusy || !nextButton.dataset.month;
            }
        }

        function updateMonthNavigation(data) {
            const updateButton = (button, month, label) => {
                if (!button) return;

                button.dataset.month = month;

                button.querySelector("[data-month-name]").textContent = label;
            };

            updateButton(
                prevButton,
                data.prev_month,
                data.prev_month_label
            );

            updateButton(
                nextButton,
                data.next_month,
                data.next_month_label
            );

            calendar.querySelector("[data-calendar-month-label]").textContent =
                data.label;

            updateNavigationButtons();
        }

        function updateDayTabStops(activeDate) {
            const buttons = [
                ...calendar.querySelectorAll("[data-calendar-day]")
            ];

            // Prefer the selected date, otherwise use the first available day.
            const activeButton =
                buttons.find((button) => button.dataset.calendarDay === activeDate) ||
                buttons[0];

            buttons.forEach((button) => {
                button.tabIndex = button === activeButton ? 0 : -1;
            });
        }

        function setBusy(busy) {
            isBusy = busy;

            calendar.querySelectorAll("[data-calendar-day]").forEach((button) => {
                button.disabled = busy;
            });

            updateNavigationButtons();

            agenda.setAttribute("aria-busy", String(busy));
            agenda.classList.toggle("is-loading", busy);
        }

        function updateSelectedDay(date) {
            calendar.querySelectorAll(".calendar-day").forEach((day) => {
                const selected = day.dataset.date === date;

                day.classList.toggle("is-selected", selected);

                const button = day.querySelector("[data-calendar-day]");

                if (button) {
                    button.setAttribute("aria-pressed", String(selected));
                }
            });

            selectedDate = date;
            updateDayTabStops(date);
        }

        function getNextEventDay() {
            const buttons = [
                ...calendar.querySelectorAll("[data-calendar-day]")
            ];

            return buttons.find(
                (button) => button.dataset.calendarDay > selectedDate
            );
        }

        function getPreviousEventDay() {
            const buttons = [
                ...calendar.querySelectorAll("[data-calendar-day]")
            ];

            return buttons
                .filter((button) => button.dataset.calendarDay < selectedDate)
                .at(-1);
        }

        async function fetchAgenda(date) {
            const url = new URL(
                calendar.dataset.calendarDayUrl,
                window.location.href
            );

            url.searchParams.set("date", date);
            url.searchParams.set("lang", calendar.dataset.calendarLang);

            const response = await fetch(url);

            if (!response.ok) {
                throw new Error(`Agenda request failed: ${response.status}`);
            }

            return response.json();
        }

        async function loadDay(date, focusTarget = "agenda") {
            if (date === selectedDate || isBusy) return;

            const currentRequest = ++requestId;
            let loaded = false;

            setBusy(true);

            try {
                const data = await fetchAgenda(date);

                if (currentRequest !== requestId) return;

                agenda.innerHTML = data.html;
                updateSelectedDay(date);

                loaded = true;

            } catch (error) {
                console.error("Unable to load calendar agenda:", error);
                showError("Unable to load the selected day's events. Please try again.");

            } finally {
                if (currentRequest === requestId) {
                    setBusy(false);

                    // Focus only after the calendar buttons are enabled again
                    if (loaded) {
                        if (focusTarget === "day") {
                            calendar.querySelector(
                                `[data-calendar-day="${date}"]`
                            )?.focus();
                        } else {
                            agenda.querySelector("[data-agenda-title]")?.focus();
                        }
                    }
                }
            }
        }

        async function loadMonth(month) {
            if (month === currentMonth || isBusy) return;

            setBusy(true);
            calendarContent.classList.add("is-loading");
            calendarContent.setAttribute("aria-busy", "true");

            try {
                const url = new URL(
                    calendar.dataset.calendarMonthUrl,
                    window.location.href
                );

                url.searchParams.set("month", month);
                url.searchParams.set("lang", calendar.dataset.calendarLang);

                const response = await fetch(url);

                if (!response.ok) {
                    throw new Error(`Month request failed: ${response.status}`);
                }

                const data = await response.json();

                // Replace the calendar grid
                calendarContent.innerHTML = data.html;

                currentMonth = data.month;
                updateMonthNavigation(data);

                // Select the first date with entries
                const firstAvailableDay = calendarContent.querySelector(
                    "[data-calendar-day]"
                );

                // If there are no entries, use the first of the month
                const date = firstAvailableDay
                    ? firstAvailableDay.dataset.calendarDay
                    : `${data.month}-01`;

                // Load the corresponding agenda
                const agendaData = await fetchAgenda(date);

                agenda.innerHTML = agendaData.html;
                updateSelectedDay(date);

            } catch (error) {
                console.error("Unable to load calendar agenda:", error);
                showError("Unable to load the selected month. Please try again.");

            } finally {
                setBusy(false);
                calendarContent.classList.remove("is-loading");
                calendarContent.removeAttribute("aria-busy");
            }
        }

        function showError(message) {
            agenda.querySelector("[data-calendar-error]")?.remove();

            const error = document.createElement("p");
            error.className = "kama-block-calendar__error";
            error.dataset.calendarError = "";
            error.setAttribute("role", "alert");
            error.textContent = message;

            agenda.append(error);
        }

        // Day selection
        calendar.addEventListener("click", (event) => {
            const button = event.target.closest("[data-calendar-day]");

            if (!button || !calendar.contains(button)) return;

            loadDay(button.dataset.calendarDay);
        });

        // Previous month
        prevButton?.addEventListener("click", () => {
            loadMonth(prevButton.dataset.month);
        });

        // Next month
        nextButton?.addEventListener("click", () => {
            loadMonth(nextButton.dataset.month);
        });

        // Keyboard navigation
        agenda.addEventListener("keydown", (event) => {
            if (event.key !== "Tab" || isBusy) {
                return;
            }

            const focusable = [
                ...agenda.querySelectorAll(
                    'a[href], button:not(:disabled), input:not(:disabled), select:not(:disabled), textarea:not(:disabled), [tabindex]:not([tabindex="-1"])'
                )
            ];

            const firstFocusable = focusable[0];
            const lastFocusable = focusable[focusable.length - 1];

            if (event.shiftKey) {
                // Move backwards from the agenda heading to the selected day.
                if (event.target.matches("[data-agenda-title]")) {
                    const selectedDay = calendar.querySelector(
                        "[data-calendar-day][tabindex='0']"
                    );

                    if (selectedDay) {
                        event.preventDefault();
                        selectedDay.focus();
                    }
                }

                return;
            }

            // Move forwards from the last agenda element to the next event day.
            const isLastFocusable = lastFocusable
                ? event.target === lastFocusable
                : event.target.matches("[data-agenda-title]");

            if (!isLastFocusable) {
                return;
            }

            const nextDay = getNextEventDay();

            if (!nextDay) {
                return;
            }

            event.preventDefault();
            loadDay(nextDay.dataset.calendarDay, "day");
        });

        calendar.addEventListener("keydown", (event) => {
            if (event.key !== "Tab" || isBusy) {
                return;
            }

            const dayButton = event.target.closest("[data-calendar-day]");

            if (!dayButton || !calendar.contains(dayButton)) {
                return;
            }

            if (dayButton.tabIndex !== 0) {
                return;
            }

            // Move backwards to the previous event day.
            if (event.shiftKey) {
                const previousDay = getPreviousEventDay();

                if (previousDay) {
                    event.preventDefault();
                    loadDay(previousDay.dataset.calendarDay, "day");
                }

                return;
            }

            // Move forwards from the active day button to the agenda.
            const agendaHeading = agenda.querySelector("[data-agenda-title]");

            if (agendaHeading) {
                event.preventDefault();
                agendaHeading.focus();
            }
        });

        updateNavigationButtons();
        updateDayTabStops(selectedDate);
    });
}

if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initCalendars);
} else {
    initCalendars();
}