( function ( blocks, element, blockEditor, i18n ) {
	var el = element.createElement;
	var __ = i18n.__;
	blocks.registerBlockType( 'foyerly/portal', {
		edit: function () {
			var props = blockEditor.useBlockProps( { className: 'foyerly-block-placeholder' } );
			return el(
				'div',
				props,
				el( 'strong', null, __( 'Mhr Foyerly portal', 'mhr-foyerly-client-portal' ) ),
				el( 'p', null, __( 'Visitors see a sign-in form here. Signed-in clients see their projects. Preview it on the live page.', 'mhr-foyerly-client-portal' ) )
			);
		},
		save: function () {
			return null;
		}
	} );
}( window.wp.blocks, window.wp.element, window.wp.blockEditor, window.wp.i18n ) );
