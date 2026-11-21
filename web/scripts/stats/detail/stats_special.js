// Fill the date/time dropdowns (start: beginning of the current month, end: now)
function fill_select(id, min, max, selected, months){
	var names=["Januar", "Februar", "März", "April", "Mai", "Juni", "Juli", "August", "September", "Oktober", "November", "Dezember"];
	var select=document.getElementById(id);
	for (var i=min;i<=max;i++){
		var label=months ? names[i-1] : (i<10 ? "0"+i : String(i));
		select.add(new Option(label, i, false, i===selected));
	}
}
function refresh_special(){
	var submit=document.getElementById("submit");
	var params=new URLSearchParams();
	["f_d","f_m","f_y","f_h","f_mi","f_s","t_d","t_m","t_y","t_h","t_mi","t_s","tlnum"].forEach(function (id) {
		params.append(id, document.getElementById(id).value);
	});
	submit.disabled=true;
	submit.value="Bitte warten...";
	fetch("scripts/stats/detail/stats_special.php", {method: "POST", body: params})
		.then(function (r) { if (!r.ok) throw new Error(r.status); return r.text(); })
		.then(show_special)
		.catch(function () { alert("Fehler"); show_special(null); });
}
function show_special(op){
	var submit=document.getElementById("submit");
	if (op!==null) document.getElementById("specialstats").innerHTML=op;
	submit.disabled=false;
	submit.value="Zeig mir meine Statistiken!";
}
document.addEventListener("DOMContentLoaded", function(){
	var now=new Date();
	var month=now.getMonth()+1, year=now.getFullYear();
	fill_select("f_d",1,31,1,false);
	fill_select("f_m",1,12,month,true);
	fill_select("f_y",2009,year,year,false);
	fill_select("f_h",0,23,0,false);
	fill_select("f_mi",0,59,0,false);
	fill_select("f_s",0,59,0,false);
	fill_select("t_d",1,31,now.getDate(),false);
	fill_select("t_m",1,12,month,true);
	fill_select("t_y",2009,year,year,false);
	fill_select("t_h",0,23,now.getHours(),false);
	fill_select("t_mi",0,59,now.getMinutes(),false);
	fill_select("t_s",0,59,now.getSeconds(),false);
	document.getElementById("specialform").addEventListener("submit", function(e){
		e.preventDefault();
		refresh_special();
	});
	refresh_special();
});
