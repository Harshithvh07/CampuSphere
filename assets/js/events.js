document.addEventListener("DOMContentLoaded", loadEvents);

function loadEvents() {
    fetch("events/fetch_events.php")
        .then(response => response.json())
        .then(events => {
            const container = document.getElementById("eventsList");
            container.innerHTML = "";

            if (events.length === 0) {
                container.innerHTML = "<p class='muted'>No upcoming events</p>";
                return;
            }

            events.forEach(event => {
                const eventDate = new Date(event.event_date + "T" + event.start_time);

                const day   = eventDate.getDate();
                const month = eventDate.toLocaleString('default', { month: 'short' });
                const time  = eventDate.toLocaleTimeString([], {
                    hour:   '2-digit',
                    minute: '2-digit'
                });

                const card = document.createElement("div");
                card.className = "event-item";

                card.innerHTML = `
                    <div class="event-date">
                        <span class="day">${day}</span>
                        <span class="month">${month}</span>
                    </div>
                    <div class="event-info">
                        <div class="event-title">${event.title}</div>
                        <div class="event-meta">${event.club_name} · ${time}</div>
                        <a href="events/view_event.php?id=${event.id}" class="event-view">View</a>
                    </div>
                `;

                container.appendChild(card);
            });
        })
        .catch(() => {
            const container = document.getElementById("eventsList");
            if (container) {
                container.innerHTML = "<p class='muted'>Unable to load events</p>";
            }
        });
}