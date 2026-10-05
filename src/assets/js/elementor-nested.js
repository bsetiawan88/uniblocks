/**
 * Elementor editor: register the element type of each Uniblocks slot widget (`window.uniblocksBlockNested`, a list of widget names),
 * as Elementor 4.4.2 does for its nested widgets: on `elementor/nested-element-type-loaded`, a subclass of `NestedElementBase` per widget type.
 */
elementorCommon.elements.$window.on('elementor/nested-element-type-loaded', () => (window.uniblocksBlockNested || []).forEach((type) => elementor.elementsManager.registerElementType(new (class extends elementor.modules.elements.types.NestedElementBase {
	getType() {
		return type;
	}
})())));
