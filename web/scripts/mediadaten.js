(function () {
	// Data from the data-chart attribute (templates/media/show.html.twig, MediaStats::chart())
	var canvas = document.getElementById("loginChart");
	var d = JSON.parse(canvas.dataset.chart);
	var fmt = new Intl.NumberFormat("de-DE");
	// Oldest month first, the current month last: the newest months get the strongest colours
	var colors = ["#a0a0a0", "#eb6834", "#2a78d6"].slice(-d.months.length);
	new Chart(canvas, {
		type: "line",
		data: {
			labels: d.labels,
			datasets: d.months.map(function (m, i) {
				return { label: m.label, data: m.data, borderColor: colors[i], backgroundColor: colors[i] };
			})
		},
		options: {
			maintainAspectRatio: false,
			interaction: { mode: "index", intersect: false },
			elements: {
				line: { borderWidth: 2, tension: 0.25 },
				point: { radius: 0, hoverRadius: 5, hitRadius: 8 }
			},
			scales: {
				x: { title: { display: true, text: "Tag" }, grid: { display: false } },
				y: { beginAtZero: true, title: { display: true, text: "Logins" },
					ticks: { callback: function (v) { return fmt.format(v); } },
					grid: { color: "rgba(0,0,0,0.08)" } }
			},
			plugins: {
				legend: { position: "top", align: "end", labels: { boxWidth: 12, boxHeight: 2 } },
				tooltip: {
					callbacks: {
						title: function (items) { return "Tag " + items[0].label; },
						label: function (c) { return " " + c.dataset.label + ": " + fmt.format(c.parsed.y); }
					}
				}
			}
		}
	});
})();
