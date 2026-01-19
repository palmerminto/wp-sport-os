jQuery( document ).ready(
	function($){

		// Tiptip
		$( ".sp-tip" ).tipTip(
			{
				delay: 200,
				fadeIn: 100,
				fadeOut: 100
			}
		);
		$( ".sp-desc-tip" ).tipTip(
			{
				delay: 200,
				fadeIn: 100,
				fadeOut: 100,
				defaultPosition: 'right'
			}
		);

		// Initialize Chosen on all selects with chosen-select class
		function initChosen() {
			$( ".chosen-select, #poststuff #post_author_override" ).each(function() {
				if ( ! $( this ).hasClass( 'chosen-done' ) ) {
					$( this ).chosen(
						{
							allow_single_deselect: true,
							search_contains: true,
							single_backstroke_delete: false,
							disable_search_threshold: 10,
							placeholder_text_multiple: typeof localized_strings !== 'undefined' ? localized_strings.none : 'None',
							width: '100%'
						}
					).addClass( 'chosen-done' );
				}
			});
		}

		// Initialize immediately
		initChosen();
		
		// Also initialize after a short delay to catch any dynamically added selects
		setTimeout( initChosen, 100 );
	}
);
