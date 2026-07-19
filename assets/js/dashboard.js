/** Dashboard visual interactions, chart animation, and widget customization. */
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-chart]').forEach(function (chart) { window.setTimeout(function(){chart.classList.add('is-loaded');},100); });
    var customizer=document.getElementById('dashboardCustomizer');
    var toggle=document.getElementById('dashboardCustomizerToggle');
    var key='smkIcpDashboardWidgets';
    function applyWidgets(){var saved={};try{saved=JSON.parse(localStorage.getItem(key)||'{}')}catch(e){}document.querySelectorAll('[data-dashboard-widget]').forEach(function(widget){var name=widget.getAttribute('data-dashboard-widget');var visible=saved[name]!==false;widget.style.display=visible?'':'none';var checkbox=document.querySelector('[data-widget-control="'+name+'"]');if(checkbox)checkbox.checked=visible;});}
    if(customizer&&toggle){toggle.addEventListener('click',function(){customizer.classList.toggle('is-open');});customizer.querySelectorAll('[data-widget-control]').forEach(function(input){input.addEventListener('change',function(){var saved={};try{saved=JSON.parse(localStorage.getItem(key)||'{}')}catch(e){}saved[input.getAttribute('data-widget-control')]=input.checked;localStorage.setItem(key,JSON.stringify(saved));applyWidgets();});});applyWidgets();}
});
