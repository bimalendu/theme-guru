import { Button } from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import Section, { StepIntro } from '../components/Section';

export default function HelpPanel( { onRestartWizard } ) {
	const urls = window.themeGuru.urls;
	const faqs = [
		{
			q: __(
				'How do I change the words and pictures on a page?',
				'theme-guru'
			),
			a: __(
				'Go to Pages, click the page, then click any text to type over it. To change a picture, click it and choose “Replace”.',
				'theme-guru'
			),
			link: [ urls.pages, __( 'Go to my pages', 'theme-guru' ) ],
		},
		{
			q: __(
				'How do I add a new section, like testimonials or prices, to a page?',
				'theme-guru'
			),
			a: __(
				'While editing a page, click the blue + button at the top, choose “Patterns”, then pick from the ready-made sections. They use your colours and fonts automatically.',
				'theme-guru'
			),
			link: [ urls.newPage, __( 'Create a new page', 'theme-guru' ) ],
		},
		{
			q: __( 'How do I change what’s in my menu?', 'theme-guru' ),
			a: __(
				'Open the menu editor, then add, remove or drag pages into the order you want.',
				'theme-guru'
			),
			link: [ urls.navigation, __( 'Edit my menu', 'theme-guru' ) ],
		},
		{
			q: __(
				'How do I choose which page is my home page?',
				'theme-guru'
			),
			a: __(
				'In Settings → Reading, choose “A static page” and pick your home page. Starter sites do this for you.',
				'theme-guru'
			),
			link: [
				urls.readingOptions,
				__( 'Open reading settings', 'theme-guru' ),
			],
		},
		{
			q: __(
				'I changed something here but my site looks the same.',
				'theme-guru'
			),
			a: __(
				'Make sure you pressed “Publish”. If it still looks the same, something may have been changed in the Site Editor, which takes priority. Check the History tab to undo those edits.',
				'theme-guru'
			),
		},
		{
			q: __( 'Can I break my site?', 'theme-guru' ),
			a: __(
				'No. Theme Guru never changes your pages or posts, and every design change is backed up in History so you can go back with one click.',
				'theme-guru'
			),
		},
		{
			q: __( 'I want even more control.', 'theme-guru' ),
			a: __(
				'The WordPress Site Editor lets you change any part of any template. Changes made there sit on top of your Theme Guru design.',
				'theme-guru'
			),
			link: [
				urls.siteEditor,
				__( 'Open the Site Editor', 'theme-guru' ),
			],
		},
	];

	return (
		<div className="tg-step">
			<StepIntro title={ __( 'Help', 'theme-guru' ) }>
				{ __( 'Answers to common questions.', 'theme-guru' ) }
			</StepIntro>
			{ faqs.map( ( f ) => (
				<Section key={ f.q } title={ f.q }>
					<p>{ f.a }</p>
					{ f.link && (
						<Button
							variant="secondary"
							href={ f.link[ 0 ] }
							target="_blank"
						>
							{ f.link[ 1 ] }
						</Button>
					) }
				</Section>
			) ) }
			<Section
				title={ __( 'Run the setup wizard again', 'theme-guru' ) }
				help={ __(
					'Go through the steps from the beginning. Nothing changes until you publish.',
					'theme-guru'
				) }
			>
				<Button variant="secondary" onClick={ onRestartWizard }>
					{ __( 'Start the wizard', 'theme-guru' ) }
				</Button>
			</Section>
		</div>
	);
}
