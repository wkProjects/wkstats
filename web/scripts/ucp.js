// Profile page (/ucp): characters left for textareas with data-counter (the limit itself is the maxlength attribute)
document.addEventListener("DOMContentLoaded", function(){
	document.querySelectorAll("textarea[data-counter]").forEach(function(area){
		var counter=document.getElementById(area.dataset.counter);
		area.addEventListener("input", function(){
			counter.textContent=Math.max(0, area.maxLength - area.value.length);
		});
	});
});
