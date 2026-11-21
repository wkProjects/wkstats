document.addEventListener("DOMContentLoaded", function(){
	// Select the whole code when a code box gets focus
	document.querySelectorAll("textarea.scripts").forEach(function(area){
		area.addEventListener("focus", function(){ area.select(); });
	});
	// Colour picker for the graphic: update preview image and embed code
	var farbe=document.getElementById("farbe");
	farbe.addEventListener("change", function(){
		var src=farbe.dataset.graphicBase+farbe.value+".png";
		document.getElementById("test").src=src;
		document.getElementById("code").textContent="<img src='"+src+"' alt='' />";
	});
});
