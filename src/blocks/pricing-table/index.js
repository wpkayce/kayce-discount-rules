import { registerBlockType } from '@wordpress/blocks';
import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import { PanelBody, TextControl } from '@wordpress/components';
import { __, sprintf } from '@wordpress/i18n';

import metadata from './block.json';

function Edit( { attributes, setAttributes } ) {
	const blockProps = useBlockProps();
	const { productId, title } = attributes;

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Settings', 'kayce-discount-rules' ) }>
					<TextControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Heading', 'kayce-discount-rules' ) }
						help={ __(
							'Leave empty to use the heading from the plugin settings.',
							'kayce-discount-rules'
						) }
						value={ title || '' }
						onChange={ ( value ) =>
							setAttributes( { title: value || undefined } )
						}
					/>
					<TextControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						type="number"
						min="0"
						label={ __( 'Product ID', 'kayce-discount-rules' ) }
						help={ __(
							'Leave at 0 to use the product being viewed.',
							'kayce-discount-rules'
						) }
						value={ productId }
						onChange={ ( value ) =>
							setAttributes( {
								productId: parseInt( value, 10 ) || 0,
							} )
						}
					/>
				</PanelBody>
			</InspectorControls>
			<div { ...blockProps }>
				<div className="kayce-dr-tables">
					<p className="kayce-dr-tables__title">
						{ title ||
							__(
								'Buy more, save more',
								'kayce-discount-rules'
							) }
					</p>
					<table className="kayce-dr-table">
						<thead>
							<tr>
								<th>
									{ __( 'Quantity', 'kayce-discount-rules' ) }
								</th>
								<th>
									{ __( 'Discount', 'kayce-discount-rules' ) }
								</th>
							</tr>
						</thead>
						<tbody>
							<tr>
								<td>
									{ sprintf(
										/* translators: 1: minimum quantity, 2: maximum quantity */
										__(
											'%1$d – %2$d',
											'kayce-discount-rules'
										),
										5,
										9
									) }
								</td>
								<td>
									{ sprintf(
										/* translators: %s: percentage number */
										__(
											'%s%% off',
											'kayce-discount-rules'
										),
										'10'
									) }
								</td>
							</tr>
							<tr>
								<td>
									{ sprintf(
										/* translators: %d: minimum quantity */
										__( '%d+', 'kayce-discount-rules' ),
										10
									) }
								</td>
								<td>
									{ sprintf(
										/* translators: %s: percentage number */
										__(
											'%s%% off',
											'kayce-discount-rules'
										),
										'20'
									) }
								</td>
							</tr>
						</tbody>
					</table>
					<p className="kayce-dr-muted">
						{ __(
							'Preview. The real tiers come from your bulk pricing rules and only show on products they apply to.',
							'kayce-discount-rules'
						) }
					</p>
				</div>
			</div>
		</>
	);
}

registerBlockType( metadata.name, { edit: Edit } );
