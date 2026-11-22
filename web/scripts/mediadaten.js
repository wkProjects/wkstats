(function () {
	// Data from the data-chart attribute (templates/media/show.html.twig, MediaStats::chart())
	var canvas = document.getElementById("loginChart");
	var d = JSON.parse(canvas.dataset.chart);
	var fmt = new Intl.NumberFormat("de-DE");
	new Chart(canvas, {
		type: "line",
		data: {
			labels: d.labels,
			datasets: [
				{ label: d.prev.label, data: d.prev.data, borderColor: "#eb6834", backgroundColor: "#eb6834" },
				{ label: d.cur.label, data: d.cur.data, borderColor: "#2a78d6", backgroundColor: "#2a78d6" }
			]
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
