{{--
  Department logo. The single source for the mark everywhere it appears:
  fixed square pixel box (no layout shift), shared alt text, UI-chrome
  derivative (128px source stays crisp down to rail sizes). Icons and
  favicons are separate static files, not this component.
--}}
@props(['size' => 40, 'priority' => false, 'class' => ''])
<x-ui.img src="/images/chs-sc-logo-128.png" alt="CHS Student Council logo" :width="$size" :height="$size" :priority="$priority" class="ui-logo{{ $class ? ' '.$class : '' }}" />
