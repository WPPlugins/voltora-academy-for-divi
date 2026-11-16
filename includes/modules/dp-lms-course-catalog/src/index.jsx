// External library dependencies driven exclusively via active window runtimes

// WordPress package dependencies.
const { addAction } = window?.vendor?.wp?.hooks;

// Divi package dependencies.
const {
  // Renderer - HTML ModuleContainer
  ModuleContainer,
  // Renderer - Styles
  StyleContainer,
  // Renderer - Classnames
  elementClassnames,
} = window?.divi?.module;

const { registerModule } = window?.divi?.moduleLibrary;

// Module metadata that is used in both Frontend and Visual Builder.
import metadata from './module.json';

/**
 * React function component for rendering module style.
 */
const ModuleStyles = ({ attrs, elements, settings, orderClass, mode, state, noStyleTag }) => (
  <StyleContainer mode={mode} state={state} noStyleTag={noStyleTag}>
    {/* Element: Module */}
    {elements.style({
      attrName: 'module',
      styleProps: {
        disabledOn: {
          disabledModuleVisibility: settings?.disabledModuleVisibility,
        },
      },
    })}
    {/* Element: Title */}
    {elements.style({ attrName: 'title' })}
    {/* Element: Content */}
    {elements.style({ attrName: 'content' })}
  </StyleContainer>
);

/**
 * React function component for registering module script data.
 */
const ModuleScriptData = ({ elements }) => (
  <React.Fragment>
    {elements.scriptData({ attrName: 'module' })}
  </React.Fragment>
);

/**
 * Function for registering module classnames.
 */
const moduleClassnames = ({ classnamesInstance, attrs }) => {
  // Add element classnames.
  classnamesInstance.add(
    elementClassnames({
      attrs: attrs?.module?.decoration ?? {},
    })
  );
};

/**
 * Voltora Course Catalog Module Integration.
 */
const VoltoraCourseCatalog = {
  // Metadata that is used on Visual Builder and Frontend
  metadata,
  // Layout renderer components.
  renderers: {
    // React Function Component for rendering module's output on layout area.
    edit: ({ attrs, id, name, elements }) => (
      <ModuleContainer
        attrs={attrs}
        elements={elements}
        id={id}
        moduleClassName="dp_lms_course_catalog"
        name={name}
        scriptDataComponent={ModuleScriptData}
        stylesComponent={ModuleStyles}
        classnamesFunction={moduleClassnames}
      >
        {elements.styleComponents({ attrName: 'module' })}
        <div className="dp-lms-marketplace-container et_pb_module_inner">
          {/* Builder-only placeholder (visible only in Visual Builder) */}
          <div className="dp-lms-marketplace-builder-placeholder">
            <h3>Voltora Course Catalog</h3>
            <p>
              Course catalog renders perfectly on the live frontend.
            </p>
          </div>
        </div>
      </ModuleContainer>
    ),
  },
};

// Register module matching the exact Gutenberg block namespace standard
addAction('divi.moduleLibrary.registerModuleLibraryStore.after', 'dp/lms-course-catalog', () => {
  registerModule(VoltoraCourseCatalog.metadata, VoltoraCourseCatalog);
});