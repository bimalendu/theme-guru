/**
 * A titled block inside a step, with optional plain-language help.
 *
 * @param {Object}  props           Props.
 * @param {string}  props.title     Heading.
 * @param {string}  props.help      Help text.
 * @param {Element} props.children  Content.
 * @param {string}  props.className Extra class.
 * @return {Element} Section.
 */
export default function Section( { title, help, children, className = '' } ) {
	return (
		<section className={ `tg-section ${ className }` }>
			{ title && <h3 className="tg-section__title">{ title }</h3> }
			{ help && <p className="tg-section__help">{ help }</p> }
			{ children }
		</section>
	);
}

export function StepIntro( { title, children } ) {
	return (
		<header className="tg-step-intro">
			<h2>{ title }</h2>
			{ children && <p>{ children }</p> }
		</header>
	);
}
