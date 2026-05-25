BX.addCustomEvent('BX.Main.Filter:apply', function (command, params) {
    if (!command) return;

    let workarea = $('#' + command);

    $.post(window.location.href).done(function (data) {
        let response = $('<div>').html(data);
        let newContent = response.find('#' + command);

        if (newContent.length) {
            workarea.html(newContent.html());
        }
    }).fail(function () {
        console.error('Ошибка загрузки данных');
    });
});
function createChart(chartData) {
    am4core.ready(function() {

// Themes begin
        am4core.useTheme(am4themes_animated);
// Themes end


        let chart = am4core.create("chartdiv", am4plugins_forceDirected.ForceDirectedTree);
        let networkSeries = chart.series.push(new am4plugins_forceDirected.ForceDirectedSeries());

        chart.data = [JSON.parse(chartData)];

        networkSeries.dataFields.value = "value";
        networkSeries.dataFields.name = "name";
        networkSeries.dataFields.children = "children";
        networkSeries.nodes.template.tooltipText = "{name}:{value}";
        networkSeries.nodes.template.fillOpacity = 1;

        networkSeries.nodes.template.label.text = "{name}";
        networkSeries.nodes.template.label.fill = am4core.color("#323330");
        /*networkSeries.nodes.template.label.hideOversized = true;
        networkSeries.nodes.template.label.truncate = true;*/
        networkSeries.fontSize = 10;
        networkSeries.minRadius = 35;
        networkSeries.maxRadius = 100;

        networkSeries.links.template.strokeWidth = 1;

        let hoverState = networkSeries.links.template.states.create("hover");
        hoverState.properties.strokeWidth = 3;
        hoverState.properties.strokeOpacity = 1;

        networkSeries.nodes.template.events.on("over", function(event) {
            event.target.dataItem.childLinks.each(function(link) {
                link.isHover = true;
            })
            if (event.target.dataItem.parentLink) {
                event.target.dataItem.parentLink.isHover = true;
            }

        })

        networkSeries.nodes.template.events.on("out", function(event) {
            event.target.dataItem.childLinks.each(function(link) {
                link.isHover = false;
            })
            if (event.target.dataItem.parentLink) {
                event.target.dataItem.parentLink.isHover = false;
            }
        })

    }); // end am4core.ready()
}