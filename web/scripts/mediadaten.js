(function () {
	// Data from the data-chart attribute (templates/media/show.html.twig, MediaStats::chart())
	var canvas = document.getElementById("loginChart");
	var d = JSON.parse(canvas.dataset.chart);
	var fmt = new Intl.NumberFormat("de-DE");
	// Oldest month first, the current month last: the newest months get the strongest colours
	var colors = ["#c79a2b", "#8b6bbf", "#3b9a72", "#a0a0a0", "#eb6834", "#2a78d6"].slice(-d.months.length);
	var checkboxes = document.querySelectorAll(".chart-months input[type='checkbox'][data-month]");
	var byMonth = {};
	checkboxes.forEach(function (cb) {
		byMonth[Number(cb.dataset.month)] = cb;
	});
	var chart = new Chart(canvas, {
		type: "line",
		data: {
			labels: d.labels,
			datasets: d.months.map(function (m, i) {
				var cb = byMonth[i];
				return {
					label: m.label,
					data: m.data,
					borderColor: colors[i],
					backgroundColor: colors[i],
					hidden: cb ? !cb.checked : !m.active
				};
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
				// Replaced by the checkboxes in templates/media/show.html.twig
				legend: { display: false },
				tooltip: {
					callbacks: {
						title: function (items) { return "Tag " + items[0].label; },
						label: function (c) { return " " + c.dataset.label + ": " + fmt.format(c.parsed.y); }
					}
				}
			}
		}
	});
	checkboxes.forEach(function (cb) {
		cb.addEventListener("change", function () {
			chart.setDatasetVisibility(Number(cb.dataset.month), cb.checked);
			chart.update();
		});
	});
})();
